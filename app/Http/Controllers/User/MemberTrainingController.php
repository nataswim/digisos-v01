<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PlanningSwimmer;
use App\Models\TrainingCompletion;
use App\Models\TrainingExercise;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes entraînements : séances publiées pour les nageurs rattachés au compte,
 * en vue semaine ou mois (choix mémorisé pour la session), fiche d'une séance et « Séance faite ✓ » avec ressenti.
 */
class MemberTrainingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }

        // Vue : ?vue=mois|semaine, sinon le dernier choix (session), sinon la semaine
        $view = in_array($request->query('vue'), ['mois', 'semaine'], true) ? $request->query('vue') : $request->session()->get('training_view', 'semaine');
        $request->session()->put('training_view', $view);

        $swimmers = PlanningSwimmer::linkedTo($user->id)->orderBy('first_name')->get();
        $next = TrainingSession::visibleToAccount($user)
            ->whereDate('session_date', '>=', today())
            ->orderBy('session_date')->orderBy('starts_at')
            ->first();

        if ($view === 'mois') {
            try {
                $first = Carbon::createFromFormat('Y-m-d', $request->query('mois') . '-01')->startOfMonth();
            } catch (\Throwable $e) {
                $first = today()->startOfMonth();
            }
            $from = $first->copy()->startOfWeek(Carbon::MONDAY);
            $to = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        } else {
            try {
                $from = Carbon::createFromFormat('Y-m-d', (string) $request->query('semaine'))->startOfWeek(Carbon::MONDAY);
            } catch (\Throwable $e) {
                $from = today()->startOfWeek(Carbon::MONDAY);
            }
            $to = $from->copy()->addDays(6);
            $first = $from;
        }

        $sessions = TrainingSession::visibleToAccount($user)
            ->with(['swimmers' => fn ($q) => $q->linkedTo($user->id), 'completions'])
            ->whereBetween('session_date', [$from->toDateString(), $to->toDateString() . ' 23:59:59'])
            ->orderBy('session_date')->orderBy('starts_at')
            ->get();

        return view('user.training.index', [
            'view' => $view,
            'monday' => $from,
            'month' => $first,
            'days' => collect(range(0, $from->diffInDays($to)))->map(fn ($i) => $from->copy()->addDays($i)),
            'sessions' => $sessions->groupBy(fn ($s) => $s->session_date->toDateString()),
            'swimmers' => $swimmers,
            'next' => $next,
        ]);
    }

    public function show(Request $request, TrainingSession $training): View
    {
        $this->authorizeView($request, $training);

        return view('user.training.show', [
            'session' => $training,
            'exercises' => $training->exercises(),
            'completions' => TrainingCompletion::where('training_session_id', $training->id)
                ->whereIn('planning_swimmer_id', $training->swimmers->pluck('id'))->get()->keyBy('planning_swimmer_id'),
        ]);
    }

    /**
     * Mode « Lancer la séance » (téléphone) : un exercice à la fois, minuteur des séries et des récupérations
     * avec bip, puis « Séance faite » à la fin. Seulement pour les séances avec exercices (PPG, maison).
     */
    public function run(Request $request, TrainingSession $training): View|RedirectResponse
    {
        $this->authorizeView($request, $training);
        if ($training->isSwim() || $training->hasSteps() || empty($training->items())) {
            return redirect()->route('user.training.show', $training);
        }
        $exercises = $training->exercises();

        // Programme à dérouler : un élément par exercice et par tour
        $plan = [];
        $rounds = max(1, (int) $training->rounds);
        for ($tour = 1; $tour <= $rounds; $tour++) {
            foreach ($training->items() as $item) {
                $ex = $exercises->get($item['exercise_id'] ?? null);
                $plan[] = [
                    'name' => $ex?->name ?? 'Exercice',
                    'image' => $ex?->image,
                    'video' => $ex?->loop_video,
                    'level' => $ex?->level,
                    'note' => $item['note'] ?? null,
                    'load' => $item['load'] ?? null,
                    'sets' => max(1, (int) ($item['sets'] ?? 1)),
                    'reps' => (int) ($item['reps'] ?? 0),
                    'duration' => (int) ($item['duration'] ?? 0),
                    'rest_sets' => (int) ($item['rest_sets'] ?? 0),
                    'rest_after' => (int) ($item['rest_after'] ?? 0),
                    'description' => TrainingExercise::lines($ex?->description),
                    'tips' => TrainingExercise::lines($ex?->tips),
                    'round' => $tour,
                ];
            }
        }

        return view('user.training.run', [
            'session' => $training,
            'plan' => $plan,
            'rounds' => $rounds,
            'completions' => TrainingCompletion::where('training_session_id', $training->id)
                ->whereIn('planning_swimmer_id', $training->swimmers->pluck('id'))->get()->keyBy('planning_swimmer_id'),
        ]);
    }

    /** « Séance faite ✓ » pour un nageur du compte, avec ressenti et commentaire (modifiable). */
    public function complete(Request $request, TrainingSession $training): RedirectResponse
    {
        $data = $request->validate([
            'planning_swimmer_id' => ['required', 'integer'],
            'feeling' => ['nullable', Rule::in(array_keys(TrainingCompletion::FEELINGS))],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $swimmer = $training->swimmers()->linkedTo($request->user()->id)->whereKey($data['planning_swimmer_id'])->first();
        abort_unless($swimmer && $training->isPublished() && ! $training->isInternal(), 403);
        if ($training->session_date->isAfter(today())) {
            return back()->with('error', 'Cette séance est prévue le ' . $training->session_date->format('d/m/Y') . ' : vous pourrez la cocher une fois faite.');
        }

        TrainingCompletion::updateOrCreate(
            ['training_session_id' => $training->id, 'planning_swimmer_id' => $swimmer->id],
            ['user_id' => $request->user()->id, 'feeling' => $data['feeling'] ?? null, 'comment' => $data['comment'] ?? null, 'done_at' => now()]
        );

        $message = 'Bravo ' . $swimmer->first_name . ' ! Séance notée comme faite : le coach le voit.';
        if ($request->input('retour') === 'fiche') {
            return redirect()->to(route('user.training.show', $training) . '#seance-faite')->with('success', $message);
        }

        return back()->with('success', $message);
    }

    /** Séance publiée, non interne, et visant un nageur du compte ; sinon 404. Charge les nageurs du compte. */
    private function authorizeView(Request $request, TrainingSession $training): void
    {
        abort_unless(
            $training->isPublished() && ! $training->isInternal()
            && $training->swimmers()->linkedTo($request->user()->id)->exists(),
            404
        );
        $training->load(['swimmers' => fn ($q) => $q->linkedTo($request->user()->id)]);
    }

    public function uncomplete(Request $request, TrainingSession $training, PlanningSwimmer $swimmer): RedirectResponse
    {
        abort_unless($training->swimmers()->linkedTo($request->user()->id)->whereKey($swimmer->id)->exists(), 403);
        TrainingCompletion::where(['training_session_id' => $training->id, 'planning_swimmer_id' => $swimmer->id])->delete();

        return back()->with('success', 'Séance remise « à faire ».');
    }
}
