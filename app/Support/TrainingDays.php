<?php

namespace App\Support;

use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\PresenceIntent;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jours d'entraînement de chaque nageur : dans un même groupe, chacun vient 1, 2… ou toutes les séances.
 *
 * Règle : un créneau est « habituel » pour un nageur, sauf si la famille (ou un coach) a réglé les jours
 * de la période du créneau (scolaire ou vacances) sans cocher ce créneau. Période non réglée = tous les créneaux.
 * Les séances supplémentaires (sans créneau) restent comptées pour tous.
 *
 * Effets : Mes présences (seulement ses jours + « Je viens en plus »), appel du coach (attendus du jour),
 * statistiques (taux sur ses jours ; venue en plus = bonus, jamais une absence), rappels, agenda.
 */
class TrainingDays
{
    /** @var array<int, array{periods: array<string, bool>, slots: array<int, bool>}> */
    private array $profiles = [];

    /** @param iterable<int>|Collection $swimmerIds */
    public static function for($swimmerIds): self
    {
        $map = new self();
        $ids = collect($swimmerIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return $map;
        }
        $set = PlanningSwimmer::whereIn('id', $ids)->get(['id', 'days_scolaire_set_at', 'days_vacances_set_at']);
        $chosen = DB::table('planning_swimmer_slots')->whereIn('planning_swimmer_id', $ids)->get(['planning_swimmer_id', 'planning_slot_id'])
            ->groupBy('planning_swimmer_id');
        foreach ($set as $s) {
            $periods = array_filter(['scolaire' => (bool) $s->days_scolaire_set_at, 'vacances' => (bool) $s->days_vacances_set_at]);
            if ($periods) {
                $map->profiles[$s->id] = [
                    'periods' => $periods,
                    'slots' => array_fill_keys(($chosen->get($s->id) ?? collect())->pluck('planning_slot_id')->all(), true),
                ];
            }
        }

        return $map;
    }

    /** Le nageur est-il attendu habituellement sur ce créneau ? (séance sans créneau → oui) */
    public function expects(int $swimmerId, ?int $slotId, ?string $period): bool
    {
        if (! $slotId || ! isset($this->profiles[$swimmerId])) {
            return true;
        }
        $p = $this->profiles[$swimmerId];
        if (! isset($p['periods'][$period ?? 'scolaire'])) {
            return true;
        }

        return isset($p['slots'][$slotId]);
    }

    public function isConfigured(int $swimmerId, string $period): bool
    {
        return isset($this->profiles[$swimmerId]['periods'][$period]);
    }

    /**
     * Classement d'une présence enregistrée : 'count' (compte dans le taux), 'extra' (venu en plus : bonus),
     * 'ignore' (absent un jour qui n'est pas le sien : ne compte pas).
     */
    public function classify(int $swimmerId, ?int $slotId, ?string $period, string $status): string
    {
        if ($this->expects($swimmerId, $slotId, $period)) {
            return 'count';
        }

        return $status === 'present' ? 'extra' : 'ignore';
    }

    // ------------------------------------------------------------ créneaux d'un nageur

    /** Créneaux actifs des groupes actifs du nageur, rangés par période puis jour et heure. */
    public static function groupSlots(PlanningSwimmer $swimmer): Collection
    {
        return PlanningSlot::with('group')->active()
            ->whereIn('planning_group_id', $swimmer->groups()->where('planning_groups.is_active', true)->pluck('planning_groups.id'))
            ->chronological()->get();
    }

    /** Ids des créneaux cochés (ou tous, si la période n'est pas réglée), pour une période. */
    public static function chosenIds(PlanningSwimmer $swimmer, Collection $groupSlots, string $period): array
    {
        $slots = $groupSlots->where('period', $period);
        if (! $swimmer->{"days_{$period}_set_at"}) {
            return $slots->pluck('id')->all();
        }
        $chosen = $swimmer->trainingSlots()->pluck('planning_slots.id')->all();

        return $slots->pluck('id')->intersect($chosen)->values()->all();
    }

    /**
     * Enregistre les jours d'une période. $slotIds = null → « tous les créneaux » (période non réglée).
     * Les absences annoncées à venir sur les créneaux décochés sont retirées (le nageur n'y est plus attendu).
     */
    public static function save(PlanningSwimmer $swimmer, string $period, ?array $slotIds, ?User $by): void
    {
        $periodSlots = self::groupSlots($swimmer)->where('period', $period)->pluck('id');
        $keep = $slotIds === null ? $periodSlots : $periodSlots->intersect(array_map('intval', $slotIds));

        DB::transaction(function () use ($swimmer, $period, $periodSlots, $keep, $slotIds, $by) {
            // Remplace la sélection de cette période (les autres périodes ne bougent pas)
            $periodAll = PlanningSlot::where('period', $period)->pluck('id');
            DB::table('planning_swimmer_slots')->where('planning_swimmer_id', $swimmer->id)->whereIn('planning_slot_id', $periodAll)->delete();
            if ($slotIds !== null) {
                $now = now();
                DB::table('planning_swimmer_slots')->insert($keep->map(fn ($id) => [
                    'planning_swimmer_id' => $swimmer->id, 'planning_slot_id' => $id, 'created_at' => $now, 'updated_at' => $now,
                ])->values()->all());
            }
            $swimmer->forceFill(["days_{$period}_set_at" => $slotIds === null ? null : now(), 'days_updated_by' => $by?->id])->save();

            $dropped = $periodSlots->diff($keep);
            if ($dropped->isNotEmpty()) {
                PresenceIntent::where('planning_swimmer_id', $swimmer->id)->whereIn('planning_slot_id', $dropped)
                    ->where('status', 'absent')->whereDate('date', '>=', today())->delete();
            }
        });
    }

    /** Données du formulaire « Jours d'entraînement » : [période => label, slots, chosen, configured, summary] (périodes avec créneaux). */
    public static function periodsFor(PlanningSwimmer $swimmer): Collection
    {
        $slots = self::groupSlots($swimmer);

        return collect(PlanningSlot::PERIODS)->map(fn ($label, $period) => [
            'label' => $label,
            'slots' => $slots->where('period', $period)->values(),
            'chosen' => self::chosenIds($swimmer, $slots, $period),
            'configured' => (bool) $swimmer->{"days_{$period}_set_at"},
            'summary' => self::summary($swimmer, $slots, $period),
        ])->filter(fn ($p) => $p['slots']->isNotEmpty());
    }

    /** Enregistre depuis un formulaire (cases cochées) ; tout coché = « tous les créneaux ». Renvoie le nombre de créneaux retenus. */
    public static function saveFromForm(PlanningSwimmer $swimmer, string $period, array $slotIds, ?User $by): int
    {
        $periodSlots = self::groupSlots($swimmer)->where('period', $period)->pluck('id');
        $chosen = $periodSlots->intersect(array_map('intval', $slotIds))->values();
        self::save($swimmer, $period, $chosen->count() === $periodSlots->count() ? null : $chosen->all(), $by);

        return $chosen->count();
    }

    /** « Mardi 18 h – 19 h 30, jeudi … » ou « Tous les créneaux du groupe » */
    public static function summary(PlanningSwimmer $swimmer, Collection $groupSlots, string $period): string
    {
        $slots = $groupSlots->where('period', $period);
        if ($slots->isEmpty()) {
            return 'Aucun créneau';
        }
        if (! $swimmer->{"days_{$period}_set_at"}) {
            return 'Tous les créneaux (' . $slots->count() . ')';
        }
        $ids = self::chosenIds($swimmer, $groupSlots, $period);
        if (! $ids) {
            return 'Ne vient pas';
        }

        return $slots->whereIn('id', $ids)->map(fn ($s) => mb_strtolower($s->day_name) . ' ' . $s->time_range)->implode(', ');
    }
}
