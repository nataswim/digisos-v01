<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoachHrSimulation;
use App\Models\CoachWeekTemplate;
use App\Models\Competition;
use App\Models\User;
use App\Services\CoachHrSimulator;
use App\Support\CoachHr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Simulations de saison des heures d'un coach (administrateurs) : dates, vacances, planning hebdo scolaire
 * et vacances, dates précises (compétitions…), puis semaines supprimées ou corrigées. Consultées par le comité
 * (« Accès RH ») dans Comité directeur › Heures des coachs › Simulations.
 */
class CoachHrSimulationController extends Controller
{
    public function index(CoachHrSimulator $simulator): View
    {
        $simulations = CoachHrSimulation::with('coach')->latest('updated_at')->get();

        return view('coach-hr.simulations.index', [
            'simulations' => $simulations,
            'totals' => $simulations->mapWithKeys(fn ($s) => [$s->id => $simulator->compute($s)['totals']]),
            'area' => 'admin',
        ]);
    }

    public function create(): View
    {
        return $this->form(new CoachHrSimulation([
            'vacations' => collect(config('club.vacances', []))->map(fn ($v) => ['name' => $v[2] ?? '', 'from' => $v[0], 'to' => $v[1]])->all(),
            'slots' => [],
            'events' => [],
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $sim = CoachHrSimulation::create($this->validated($request) + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);

        return redirect()->route('admin.coach-hr.simulations.show', $sim)->with('success', 'Simulation enregistrée.');
    }

    public function edit(CoachHrSimulation $simulation): View
    {
        return $this->form($simulation);
    }

    public function update(Request $request, CoachHrSimulation $simulation): RedirectResponse
    {
        $simulation->update($this->validated($request) + ['updated_by' => $request->user()->id]);

        return redirect()->route('admin.coach-hr.simulations.show', $simulation)->with('success', 'Simulation enregistrée et recalculée.');
    }

    public function show(CoachHrSimulation $simulation, CoachHrSimulator $simulator): View
    {
        return view('coach-hr.simulations.show', [
            'sim' => $simulation->load('coach', 'author'),
            'result' => $simulator->compute($simulation),
            'area' => 'admin',
        ]);
    }

    /** Semaines supprimées ou corrigées (tableau semaine par semaine). */
    public function weeks(Request $request, CoachHrSimulation $simulation): RedirectResponse
    {
        $data = $request->validate([
            'weeks' => ['nullable', 'array', 'max:80'],
            'weeks.*.counted' => ['nullable', 'boolean'],
            'weeks.*.hours' => ['nullable', 'string', 'max:10'],
            'weeks.*.note' => ['nullable', 'string', 'max:150'],
        ]);

        $weeks = [];
        $errors = [];
        foreach ($data['weeks'] ?? [] as $monday => $w) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $monday)) {
                continue;
            }
            $minutes = CoachHrSimulator::parseHours($w['hours'] ?? null);
            if (filled($w['hours'] ?? null) && ($minutes === null || $minutes > 100 * 60)) {
                $errors["weeks.$monday.hours"] = 'Semaine du ' . \Illuminate\Support\Carbon::parse($monday)->format('d/m') . ' : heures illisibles (ex. 6, 6,5 ou 6h30).';
                continue;
            }
            $excluded = empty($w['counted']);
            if ($excluded || $minutes !== null || filled($w['note'] ?? null)) {
                $weeks[$monday] = ['excluded' => $excluded, 'minutes' => $minutes, 'note' => $w['note'] ?? null];
            }
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        $simulation->update(['weeks' => $weeks, 'updated_by' => $request->user()->id]);

        return redirect()->route('admin.coach-hr.simulations.show', $simulation)->with('success', 'Semaines enregistrées.');
    }

    public function duplicate(Request $request, CoachHrSimulation $simulation): RedirectResponse
    {
        $copy = $simulation->replicate(['created_by', 'updated_by']);
        $copy->title = mb_substr('Copie de ' . $simulation->title, 0, 120);
        $copy->created_by = $copy->updated_by = $request->user()->id;
        $copy->save();

        return redirect()->route('admin.coach-hr.simulations.edit', $copy)->with('success', 'Simulation dupliquée : modifiez-la puis enregistrez.');
    }

    public function destroy(CoachHrSimulation $simulation): RedirectResponse
    {
        $simulation->delete();

        return redirect()->route('admin.coach-hr.simulations.index')->with('success', 'Simulation supprimée.');
    }

    private function form(CoachHrSimulation $sim): View
    {
        $coaches = User::whereIn('id', DB::table('coach_hr_coaches')->pluck('user_id'))->orderBy('last_name')->orderBy('name')->get();
        $from = now()->subYear()->startOfYear();

        return view('coach-hr.simulations.form', [
            'sim' => $sim,
            'coaches' => $coaches,
            // Semaine type de chaque coach (bouton « Reprendre la semaine type »)
            'templates' => CoachWeekTemplate::whereIn('user_id', $coaches->pluck('id'))->orderBy('day_of_week')->orderBy('starts_at')->get()
                ->groupBy('user_id')->map(fn ($rows) => $rows->map(fn ($t) => [
                    'period' => $t->period, 'day' => $t->day_of_week, 'start' => substr((string) $t->starts_at, 0, 5),
                    'end' => substr((string) $t->ends_at, 0, 5), 'activity' => $t->activity, 'comment' => (string) $t->comment,
                ])->values()),
            // Compétitions du calendrier (bouton « Importer les compétitions »)
            'competitions' => Competition::whereDate('ends_on', '>=', $from)->orderBy('starts_on')->get(['id', 'title', 'starts_on', 'ends_on', 'city'])
                ->map(fn ($c) => ['title' => $c->title, 'city' => $c->city, 'from' => $c->starts_on->toDateString(), 'to' => $c->ends_on->toDateString()])->values(),
            'activities' => CoachHr::ACTIVITIES,
        ]);
    }

    private function validated(Request $request): array
    {
        $time = ['nullable', 'date_format:H:i'];
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::in(DB::table('coach_hr_coaches')->pluck('user_id')->all())],
            'title' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on', 'before_or_equal:' . \Illuminate\Support\Carbon::parse($request->input('starts_on', 'now'))->addDays(400)->toDateString()],
            'notes' => ['nullable', 'string', 'max:3000'],
            'vacations' => ['nullable', 'array', 'max:20'],
            'vacations.*.name' => ['nullable', 'string', 'max:40'],
            'vacations.*.from' => ['nullable', 'date'],
            'vacations.*.to' => ['nullable', 'date'],
            'slots' => ['nullable', 'array', 'max:80'],
            'slots.*.period' => ['required', Rule::in(array_keys(CoachHr::PERIODS))],
            'slots.*.day' => ['required', 'integer', 'between:1,7'],
            'slots.*.start' => $time,
            'slots.*.end' => $time,
            'slots.*.activity' => ['nullable', Rule::in(array_keys(CoachHr::ACTIVITIES))],
            'slots.*.comment' => ['nullable', 'string', 'max:80'],
            'events' => ['nullable', 'array', 'max:150'],
            'events.*.date' => ['nullable', 'date'],
            'events.*.label' => ['nullable', 'string', 'max:120'],
            'events.*.start' => $time,
            'events.*.end' => $time,
            'events.*.hours' => ['nullable', 'string', 'max:10'],
            'events.*.activity' => ['nullable', Rule::in(array_keys(CoachHr::ACTIVITIES))],
        ], [
            'user_id.in' => 'Choisissez un coach suivi (Gestion › RH coachs).',
            'ends_on.after_or_equal' => 'La fin doit être après le début.',
            'ends_on.before_or_equal' => 'Une simulation couvre 400 jours au maximum.',
            '*.date_format' => 'Les horaires s\'écrivent HH:MM.',
        ]);

        $vacations = collect($data['vacations'] ?? [])->filter(fn ($v) => ! empty($v['from']) && ! empty($v['to']))
            ->map(fn ($v) => ['name' => trim((string) ($v['name'] ?? '')), 'from' => min($v['from'], $v['to']), 'to' => max($v['from'], $v['to'])])
            ->sortBy('from')->values()->all();

        $slots = collect($data['slots'] ?? [])->filter(fn ($s) => CoachHrSimulator::minutesBetween($s['start'] ?? null, $s['end'] ?? null) > 0)
            ->map(fn ($s) => ['period' => $s['period'], 'day' => (int) $s['day'], 'start' => $s['start'], 'end' => $s['end'],
                'activity' => $s['activity'] ?? 'entrainement', 'comment' => trim((string) ($s['comment'] ?? ''))])
            ->sortBy(fn ($s) => $s['period'] . $s['day'] . $s['start'])->values()->all();

        $events = collect($data['events'] ?? [])->filter(fn ($e) => ! empty($e['date']))
            ->map(function ($e) {
                $minutes = CoachHrSimulator::minutesBetween($e['start'] ?? null, $e['end'] ?? null) ?: (int) CoachHrSimulator::parseHours($e['hours'] ?? null);

                return ['date' => $e['date'], 'label' => trim((string) ($e['label'] ?? '')), 'start' => $e['start'] ?? null, 'end' => $e['end'] ?? null,
                    'minutes' => $minutes, 'activity' => $e['activity'] ?? 'competition'];
            })
            ->filter(fn ($e) => $e['minutes'] > 0)->sortBy(fn ($e) => $e['date'] . ($e['start'] ?? ''))->values()->all();

        return [
            'user_id' => $data['user_id'], 'title' => $data['title'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'],
            'notes' => $data['notes'] ?? null, 'vacations' => $vacations, 'slots' => $slots, 'events' => $events,
        ];
    }
}
