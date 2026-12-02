<?php

namespace App\Services;

use App\Models\CoachExpense;
use App\Models\CoachTimeEntry;
use App\Support\CoachHr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Totaux des heures et des frais d'un coach sur une période. */
class CoachHrReport
{
    public function entries(int $userId, Carbon $from, Carbon $to): Collection
    {
        return CoachTimeEntry::where('user_id', $userId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('starts_at')->get();
    }

    public function expenses(int $userId, Carbon $from, Carbon $to): Collection
    {
        return CoachExpense::where('user_id', $userId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('id')->get();
    }

    /** Totaux : minutes (total, par activité, par période, par moment, spéciales), forfait spécial, km, frais. */
    public function totals(Collection $entries, Collection $expenses): array
    {
        return [
            'minutes' => $entries->sum('minutes'),
            'byActivity' => collect(CoachHr::ACTIVITIES)->map(fn ($l, $k) => $entries->where('activity', $k)->sum('minutes'))->filter(),
            'byPeriod' => collect(CoachHr::PERIODS)->map(fn ($l, $k) => $entries->where('period', $k)->sum('minutes'))->filter(),
            'byDayPart' => collect(CoachHr::DAY_PARTS)->map(fn ($l, $k) => $entries->where('day_part', $k)->sum('minutes'))->filter(),
            'specialMinutes' => $entries->filter->isSpecial()->sum('minutes'),
            'packageMinutes' => $entries->filter->isPackage()->sum('minutes'),
            'specialCents' => $entries->sum(fn ($e) => $e->specialCents()),
            'km' => $expenses->sum('km'),
            'kmCents' => $expenses->sum(fn ($x) => $x->kmCents()),
            'meals' => $expenses->sum('meals'),
            'mealCents' => $expenses->sum(fn ($x) => $x->mealCents()),
            'nights' => $expenses->sum('nights'),
            'lodgingCents' => $expenses->sum('lodging_cents'),
            'otherCents' => $expenses->sum('other_cents'),
            'expensesCents' => $expenses->sum(fn ($x) => $x->totalCents()),
        ];
    }

    public function forPeriod(int $userId, Carbon $from, Carbon $to): array
    {
        $entries = $this->entries($userId, $from, $to);
        $expenses = $this->expenses($userId, $from, $to);

        return ['entries' => $entries, 'expenses' => $expenses, 'totals' => $this->totals($entries, $expenses)];
    }

    /** Types d'activité comptés dans les récapitulatifs (nombre de lignes et heures). */
    public const COUNTED = ['reunion' => 'Réunions', 'competition' => 'Compétitions', 'formation' => 'Formations', 'mission' => 'Missions'];

    /**
     * Récapitulatif court : heures, nombre et heures des réunions / compétitions / formations / missions, km, frais.
     * Sans dates : depuis le début.
     */
    public function recap(int $userId, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $entries = CoachTimeEntry::where('user_id', $userId)
            ->when($from, fn ($q) => $q->where('date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('date', '<=', $to->toDateString()))
            ->get(['date', 'minutes', 'activity']);
        $expenses = CoachExpense::where('user_id', $userId)
            ->when($from, fn ($q) => $q->where('date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('date', '<=', $to->toDateString()))
            ->get();

        return $this->summarize($entries, $expenses);
    }

    /**
     * Récapitulatif semaine par semaine d'une année (semaines ISO : la semaine 1 contient le premier jeudi de janvier).
     * Seules les semaines avec des saisies sont renvoyées, la plus récente en premier.
     */
    public function weekly(int $userId, int $year): Collection
    {
        $from = Carbon::now()->setISODate($year, 1)->startOfWeek();
        $to = Carbon::now()->setISODate($year + 1, 1)->startOfWeek()->subDay();
        $entries = CoachTimeEntry::where('user_id', $userId)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get(['date', 'minutes', 'activity']);
        $expenses = CoachExpense::where('user_id', $userId)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();

        $mondays = $entries->pluck('date')->merge($expenses->pluck('date'))
            ->map(fn ($d) => $d->copy()->startOfWeek()->toDateString())->unique()->sortDesc()->values();

        return $mondays->map(function ($monday) use ($entries, $expenses) {
            $start = Carbon::parse($monday);
            $end = $start->copy()->addDays(6);
            $in = fn ($rows) => $rows->filter(fn ($r) => $r->date->between($start, $end));

            return ['monday' => $start, 'sunday' => $end, 'number' => $start->isoWeek()] + $this->summarize($in($entries), $in($expenses));
        });
    }

    private function summarize(Collection $entries, Collection $expenses): array
    {
        return [
            'minutes' => $entries->sum('minutes'),
            'counts' => collect(self::COUNTED)->map(fn ($l, $k) => $entries->where('activity', $k)->count()),
            'countedMinutes' => collect(self::COUNTED)->map(fn ($l, $k) => $entries->where('activity', $k)->sum('minutes')),
            'km' => $expenses->sum('km'),
            'expensesCents' => $expenses->sum(fn ($x) => $x->totalCents()),
        ];
    }
}
