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
            'expensesCents' => $expenses->sum(fn ($x) => $x->totalCents()),
        ];
    }

    public function forPeriod(int $userId, Carbon $from, Carbon $to): array
    {
        $entries = $this->entries($userId, $from, $to);
        $expenses = $this->expenses($userId, $from, $to);

        return ['entries' => $entries, 'expenses' => $expenses, 'totals' => $this->totals($entries, $expenses)];
    }
}
