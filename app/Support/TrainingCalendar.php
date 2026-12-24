<?php

namespace App\Support;

use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Séances à venir d'un nageur, d'après les créneaux de ses groupes.
 * Période « vacances » pendant les vacances scolaires (config club.vacances), « scolaire » sinon.
 */
class TrainingCalendar
{
    /** Jours affichés à l'avance aux familles. */
    public const HORIZON = 7;

    /** Durée maximale d'une absence sur une période. */
    public const MAX_RANGE_DAYS = 90;

    public static function periodFor(Carbon $date): string
    {
        $day = $date->toDateString();
        foreach (config('club.vacances', []) as [$from, $to]) {
            if ($day >= $from && $day <= $to) {
                return 'vacances';
            }
        }

        return 'scolaire';
    }

    /** Nom des vacances en cours à cette date, sinon null. */
    public static function holidayName(Carbon $date): ?string
    {
        $day = $date->toDateString();
        foreach (config('club.vacances', []) as $v) {
            if ($day >= $v[0] && $day <= $v[1]) {
                return $v[2] ?? 'Vacances scolaires';
            }
        }

        return null;
    }

    /** Début de la séance (date + heure du créneau). */
    public static function startsAt(PlanningSlot $slot, Carbon $date): Carbon
    {
        return Carbon::parse($date->toDateString() . ' ' . substr((string) $slot->starts_at, 0, 5));
    }

    /**
     * Séances d'un nageur entre deux dates (incluses), triées : [['slot' => PlanningSlot, 'date' => Carbon, 'starts' => Carbon], …].
     * Les séances déjà commencées sont exclues si $futureOnly.
     * $scope : 'habitual' = ses jours d'entraînement (TrainingDays), 'extra' = les autres créneaux de ses groupes, 'all' = tout.
     */
    public static function sessions(PlanningSwimmer $swimmer, Carbon $from, Carbon $to, bool $futureOnly = true, string $scope = 'habitual'): Collection
    {
        $slots = PlanningSlot::with('group')->active()
            ->whereIn('planning_group_id', $swimmer->groups()->where('planning_groups.is_active', true)->pluck('planning_groups.id'))
            ->get();
        if ($scope !== 'all') {
            $days = TrainingDays::for([$swimmer->id]);
            $slots = $slots->filter(fn ($slot) => $days->expects($swimmer->id, $slot->id, $slot->period) === ($scope === 'habitual'));
        }

        $out = collect();
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $period = self::periodFor($d);
            foreach ($slots->where('day_of_week', $d->dayOfWeekIso)->where('period', $period) as $slot) {
                $starts = self::startsAt($slot, $d);
                if ($futureOnly && $starts->lte(now())) {
                    continue;
                }
                $out->push(['slot' => $slot, 'date' => $d->copy(), 'starts' => $starts]);
            }
        }

        return $out->sortBy(fn ($s) => $s['starts']->timestamp)->values();
    }

    /** Le créneau a-t-il lieu ce jour-là pour ce nageur (bon jour, bonne période, groupe du nageur) ? */
    public static function isSessionOf(PlanningSwimmer $swimmer, PlanningSlot $slot, Carbon $date): bool
    {
        return $slot->is_active
            && (int) $slot->day_of_week === $date->dayOfWeekIso
            && $slot->period === self::periodFor($date)
            && $swimmer->groups()->where('planning_groups.id', $slot->planning_group_id)->exists();
    }
}
