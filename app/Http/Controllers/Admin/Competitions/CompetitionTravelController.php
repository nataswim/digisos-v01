<?php

namespace App\Http\Controllers\Admin\Competitions;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Services\CompetitionTravel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Déplacement et covoiturage d'une compétition, côté encadrement (admin, éditeur et coach) :
 * récapitulatif avec les noms complets, placement des nageurs dans les voitures, PDF pour le jour J.
 */
class CompetitionTravelController extends Controller
{
    public function __construct(private CompetitionTravel $travel) {}

    public function show(Competition $competition)
    {
        return view('admin.competitions.travel', [
            'competition' => $competition,
            'summary' => $this->travel->summary($competition),
            'area' => $this->area(),
            'layout' => 'layouts.' . $this->area(),
        ]);
    }

    /** Fiche à imprimer pour le coach le jour J. */
    public function pdf(Competition $competition)
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.competitions.travel-pdf', [
            'competition' => $competition,
            'summary' => $this->travel->summary($competition),
        ])->setPaper('a4');

        return $pdf->download('deplacement-' . \Illuminate\Support\Str::slug($competition->title) . '.pdf');
    }

    public function storeRide(Request $request, Competition $competition): RedirectResponse
    {
        $data = $request->validate([
            'driver' => ['required', 'integer'],
            'passenger' => ['required', 'integer'],
            'leg' => ['required', Rule::in(array_keys(CompetitionRide::LEGS))],
        ]);
        $find = fn ($id) => CompetitionAttendance::with('swimmer')->where('competition_id', $competition->id)->findOrFail($id);
        $passenger = $find($data['passenger']);
        $this->travel->assign($find($data['driver']), $passenger, $data['leg'], $request->user());

        return back()->with('success', $passenger->swimmer->first_name . ' est placé(e) dans la voiture. Sa famille est prévenue.');
    }

    public function destroyRide(Competition $competition, CompetitionRide $ride): RedirectResponse
    {
        abort_unless($ride->competition_id === $competition->id, 404);
        $ride->delete();

        return back()->with('success', 'Nageur retiré de la voiture.');
    }

    private function area(): string
    {
        return match (true) {
            request()->routeIs('editor.*') => 'editor',
            request()->routeIs('coach.*') => 'coach',
            default => 'admin',
        };
    }
}
