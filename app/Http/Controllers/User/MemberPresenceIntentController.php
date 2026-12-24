<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Support\TrainingCalendar;
use App\Support\TrainingDays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes présences : la famille annonce si le nageur vient aux prochaines séances de ses groupes.
 * Sans réponse, le nageur est attendu. Réponse modifiable jusqu'au début de la séance ; la dernière réponse compte.
 */
class MemberPresenceIntentController extends Controller
{
    /** Jours affichés sur la page « Mes présences / absences » (4 semaines). */
    public const PAGE_DAYS = 28;

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }

        $swimmers = PlanningSwimmer::linkedTo($user->id)->active()->with('groups')->orderBy('first_name')->get();
        $sessions = self::upcoming($swimmers, self::PAGE_DAYS);

        // Jours d'entraînement de chaque nageur (créneaux de ses groupes, par période) et séances « en plus » possibles
        $days = $swimmers->mapWithKeys(fn ($s) => [$s->id => TrainingDays::periodsFor($s)]);
        $extras = $swimmers->mapWithKeys(function ($s) use ($sessions) {
            $taken = $sessions->get($s->id, collect())->map(fn ($r) => $r['slot']->id . '|' . $r['date']->toDateString())->flip();

            return [$s->id => TrainingCalendar::sessions($s, today(), today()->addDays(self::PAGE_DAYS - 1), true, 'extra')
                ->reject(fn ($r) => $taken->has($r['slot']->id . '|' . $r['date']->toDateString()))->values()];
        });

        return view('user.presence-intents.index', [
            'swimmers' => $swimmers,
            'sessions' => $sessions,
            'days' => $days,
            'extras' => $extras,
            'unanswered' => $sessions->sum(fn ($rows) => $rows->whereNull('intent')->count()),
            'reasons' => PresenceIntent::REASONS,
            'horizon' => self::PAGE_DAYS,
        ]);
    }

    /**
     * Prochaines séances de chaque nageur avec la réponse déjà donnée : [swimmer_id => [['slot','date','starts','intent'], …]].
     */
    public static function upcoming(Collection $swimmers, ?int $days = null): Collection
    {
        $from = today();
        $to = today()->addDays(($days ?? TrainingCalendar::HORIZON) - 1);

        $intents = PresenceIntent::whereIn('planning_swimmer_id', $swimmers->pluck('id'))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->with('responder')->get()
            ->keyBy(fn ($i) => $i->planning_swimmer_id . '|' . $i->planning_slot_id . '|' . $i->date->toDateString());

        // Ses jours d'entraînement + les séances « en plus » qu'il a annoncées (créneaux de son groupe hors de ses jours)
        return $swimmers->mapWithKeys(function ($s) use ($from, $to, $intents) {
            $key = fn ($row) => $s->id . '|' . $row['slot']->id . '|' . $row['date']->toDateString();
            $habitual = TrainingCalendar::sessions($s, $from, $to)->map(fn ($row) => $row + ['intent' => $intents->get($key($row)), 'extra' => false]);
            $extra = TrainingCalendar::sessions($s, $from, $to, true, 'extra')
                ->filter(fn ($row) => $intents->get($key($row))?->status === 'present')
                ->map(fn ($row) => $row + ['intent' => $intents->get($key($row)), 'extra' => true]);

            return [$s->id => $habitual->concat($extra)->sortBy(fn ($r) => $r['starts']->timestamp)->values()];
        });
    }

    /** Jours d'entraînement d'un nageur pour une période (cases cochées parmi les créneaux de ses groupes). */
    public function days(Request $request, int $swimmer): RedirectResponse
    {
        $swimmer = $this->swimmer($request, $swimmer);
        $data = $request->validate([
            'period' => ['required', Rule::in(array_keys(PlanningSlot::PERIODS))],
            'slots' => ['nullable', 'array'],
            'slots.*' => ['integer'],
        ]);
        $period = $data['period'];
        // Tout coché = « tous les créneaux » (les créneaux ajoutés plus tard au groupe seront inclus)
        $n = TrainingDays::saveFromForm($swimmer, $period, $data['slots'] ?? [], $request->user());
        $quand = $period === 'vacances' ? 'pendant les vacances' : 'en période scolaire';

        return redirect()->to(route('user.presence-intents.index') . '#jours-' . $swimmer->id)->with('success', $n === 0
            ? "{$swimmer->first_name} ne vient pas {$quand} : aucune séance ne lui sera demandée sur cette période."
            : "Jours d'entraînement de {$swimmer->first_name} {$quand} enregistrés ({$n} créneau(x) par semaine).");
    }

    /** Réponse pour une séance. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'swimmer' => ['required', 'integer'],
            'slot' => ['required', 'integer', 'exists:planning_slots,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(array_keys(PresenceIntent::STATUSES))],
            'reason' => ['nullable', Rule::in(array_keys(PresenceIntent::REASONS))],
            'comment' => ['nullable', 'string', 'max:255'],
        ]);

        $swimmer = $this->swimmer($request, (int) $data['swimmer']);
        $slot = PlanningSlot::findOrFail($data['slot']);
        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        if (! TrainingCalendar::isSessionOf($swimmer, $slot, $date)) {
            return back()->with('error', "Cette séance n'existe pas pour ce nageur.");
        }
        if (TrainingCalendar::startsAt($slot, $date)->lte(now())) {
            return back()->with('error', 'La séance a déjà commencé : la réponse ne peut plus être modifiée. Prévenez directement l\'entraîneur.');
        }

        $absent = $data['status'] === 'absent';
        $quand = $date->locale('fr')->translatedFormat('l j F') . ' (' . $slot->group?->name . ')';

        // Créneau qui n'est pas un de ses jours : « Je viens en plus » (présent) ou « Je ne viens plus » (on retire l'annonce)
        if (! TrainingDays::for([$swimmer->id])->expects($swimmer->id, $slot->id, $slot->period)) {
            $key = ['planning_slot_id' => $slot->id, 'date' => $date->toDateString(), 'planning_swimmer_id' => $swimmer->id];
            if ($absent) {
                PresenceIntent::where($key)->delete();

                return back()->with('success', "Séance en plus retirée : {$swimmer->first_name} n'est plus attendu(e) le {$quand}.");
            }
            PresenceIntent::updateOrCreate($key, ['status' => 'present', 'reason' => null, 'comment' => null, 'responded_by' => $request->user()->id]);

            return back()->with('success', "{$swimmer->first_name} viendra en plus le {$quand}. L'entraîneur est informé.");
        }

        PresenceIntent::updateOrCreate(
            ['planning_slot_id' => $slot->id, 'date' => $date->toDateString(), 'planning_swimmer_id' => $swimmer->id],
            [
                'status' => $data['status'],
                'reason' => $absent ? ($data['reason'] ?? null) : null,
                'comment' => $absent ? ($data['comment'] ?? null) : null,
                'responded_by' => $request->user()->id,
            ]
        );

        return back()->with('success', $absent
            ? "{$swimmer->first_name} est noté(e) absent(e) le {$quand}. L'entraîneur est informé."
            : "{$swimmer->first_name} est noté(e) présent(e) le {$quand}.");
    }

    /** Absence sur une période (voyage, blessure…), ou retour à « présent » sur la période. */
    public function range(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'swimmer' => ['required', 'integer'],
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:' . today()->addDays(TrainingCalendar::MAX_RANGE_DAYS)->toDateString()],
            'mode' => ['required', Rule::in(['absent', 'present'])],
            'reason' => ['nullable', Rule::in(array_keys(PresenceIntent::REASONS))],
            'comment' => ['nullable', 'string', 'max:255'],
        ], [
            'to.before_or_equal' => 'La période ne peut pas dépasser ' . TrainingCalendar::MAX_RANGE_DAYS . ' jours.',
            'from.after_or_equal' => 'La période doit commencer aujourd\'hui ou plus tard.',
        ]);

        $swimmer = $this->swimmer($request, (int) $data['swimmer']);
        $sessions = TrainingCalendar::sessions($swimmer, Carbon::parse($data['from']), Carbon::parse($data['to']));

        foreach ($sessions as $s) {
            $key = ['planning_slot_id' => $s['slot']->id, 'date' => $s['date']->toDateString(), 'planning_swimmer_id' => $swimmer->id];
            if ($data['mode'] === 'absent') {
                PresenceIntent::updateOrCreate($key, [
                    'status' => 'absent', 'reason' => $data['reason'] ?? null, 'comment' => $data['comment'] ?? null,
                    'responded_by' => $request->user()->id,
                ]);
            } else {
                PresenceIntent::where($key)->delete();
            }
        }

        $n = $sessions->count();
        $periode = 'du ' . Carbon::parse($data['from'])->format('d/m') . ' au ' . Carbon::parse($data['to'])->format('d/m');

        return back()->with('success', $n === 0
            ? "Aucune séance prévue pour {$swimmer->first_name} {$periode}."
            : ($data['mode'] === 'absent'
                ? "{$swimmer->first_name} est noté(e) absent(e) à {$n} séance(s) {$periode}."
                : "{$swimmer->first_name} est de nouveau attendu(e) aux {$n} séance(s) {$periode}."));
    }

    /** Nageur rattaché au compte (sinon 403). */
    private function swimmer(Request $request, int $id): PlanningSwimmer
    {
        $swimmer = PlanningSwimmer::linkedTo($request->user()->id)->active()->find($id);
        abort_unless($swimmer, 403);

        return $swimmer;
    }
}
