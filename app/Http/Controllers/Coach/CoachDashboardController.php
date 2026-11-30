<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\CoachDocument;
use App\Models\Competition;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\SwimmerNote;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace coachs : tableau de bord (accès coachs et administrateurs).
 */
class CoachDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $safe = function (callable $fn, $default) {
            try {
                return $fn();
            } catch (\Throwable $e) {
                report($e);

                return $default;
            }
        };

        // Mes heures et frais : total de la semaine (coachs suivis par le module RH)
        $hours = \App\Support\CoachHr::isTracked($request->user())
            ? \App\Models\CoachTimeEntry::where('user_id', $request->user()->id)
                ->whereBetween('date', [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString()])->sum('minutes')
            : null;

        return view('coach.dashboard', [
            'weekMinutes' => $hours,
            'user' => $request->user(),
            'counts' => [
                'groups' => $safe(fn () => PlanningGroup::active()->count(), 0),
                'training' => $safe(fn () => \App\Models\TrainingSession::whereBetween('session_date', [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString() . ' 23:59:59'])->count(), 0),
                'swimmers' => $safe(fn () => PlanningSwimmer::active()->count(), 0),
                'competitions' => $safe(fn () => Competition::upcoming()->count(), 0),
                'documents' => $safe(fn () => CoachDocument::count(), 0),
            ],
            'competitions' => $safe(fn () => Competition::upcoming()->withCount('attendances')->limit(5)->get(), collect()),
            // Absences annoncées par les familles pour les 7 prochains jours (module Mes présences)
            'absences' => $safe(fn () => \App\Models\PresenceIntent::with(['swimmer', 'slot.group'])->where('status', 'absent')
                ->whereBetween('date', [today()->toDateString(), today()->addDays(6)->toDateString()])
                ->get()->sortBy(fn ($i) => $i->date->toDateString() . ($i->slot?->starts_at ?? ''))->values(), collect()),
            'notes' => $safe(fn () => SwimmerNote::with(['swimmer', 'author'])->latest('noted_on')->latest('id')->limit(5)->get(), collect()),
            'documents' => $safe(fn () => CoachDocument::latest()->limit(5)->get(), collect()),
        ]);
    }
}
