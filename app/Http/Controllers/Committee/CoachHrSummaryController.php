<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CoachTimeEntry;
use App\Models\Membership;
use App\Models\User;
use App\Services\CommitteeReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Comité directeur → Heures des coachs : synthèse par semaine, par mois et total de la saison.
 * Visible par l'admin et les membres du comité « Accès RH coachs » (gate view-coach-hr).
 */
class CoachHrSummaryController extends Controller
{
    public function index(Request $request, CommitteeReport $report): View
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        [$from, $to] = CommitteeReport::range($season);

        $coaches = User::whereIn('id', DB::table('coach_hr_coaches')->pluck('user_id'))->orderBy('last_name')->orderBy('name')->get();
        $entries = CoachTimeEntry::whereIn('user_id', $coaches->pluck('id'))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get(['user_id', 'date', 'minutes', 'activity', 'is_holiday', 'period', 'package_label']);

        // Semaines de la saison jusqu'à aujourd'hui (ou toute la saison si elle est finie), la plus récente en premier
        $lastDay = $to->lt(today()) ? $to->copy() : today();
        $weeks = collect();
        for ($w = $lastDay->copy()->startOfWeek(Carbon::MONDAY); $w->gte($from->copy()->startOfWeek(Carbon::MONDAY)); $w->subWeek()) {
            $weeks->push($w->copy());
        }
        $months = collect();
        for ($m = $lastDay->copy()->startOfMonth(); $m->gte($from); $m->subMonth()) {
            $months->push($m->copy());
        }

        $byCoach = $entries->groupBy('user_id');
        $sum = fn ($rows, Carbon $a, Carbon $b) => $rows->filter(fn ($e) => $e->date->between($a, $b))->sum('minutes');

        $now = today();
        $grid = $coaches->mapWithKeys(function ($c) use ($byCoach, $weeks, $months, $sum, $now) {
            $rows = $byCoach->get($c->id, collect());

            return [$c->id => [
                'week' => $sum($rows, $now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY)),
                'month' => $sum($rows, $now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
                'season' => $rows->sum('minutes'),
                'special' => $rows->filter(fn ($e) => $e->isSpecial())->sum('minutes'),
                'packages' => $rows->filter(fn ($e) => $e->isPackage())->sum('minutes'),
                'vacances' => $rows->where('period', 'vacances')->sum('minutes'),
                'weeks' => $weeks->mapWithKeys(fn ($w) => [$w->toDateString() => $sum($rows, $w, $w->copy()->addDays(6))]),
                'months' => $months->mapWithKeys(fn ($m) => [$m->format('Y-m') => $sum($rows, $m, $m->copy()->endOfMonth())]),
            ]];
        });

        return view('committee.coach-hr', [
            'season' => $season, 'seasons' => $report->seasons(), 'coaches' => $coaches, 'grid' => $grid,
            'weeks' => $weeks, 'months' => $months,
        ]);
    }
}
