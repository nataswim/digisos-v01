<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CoachHrSimulation;
use App\Services\CoachHrSimulator;
use App\Support\CoachHr;
use Illuminate\View\View;

/**
 * Simulations de saison des heures des coachs, en lecture seule (admin et comité « Accès RH ») : liste, détail, PDF, CSV.
 * Création et modification : administrateurs (Admin\CoachHrSimulationController).
 */
class CoachHrSimulationController extends Controller
{
    public function index(CoachHrSimulator $simulator): View
    {
        $simulations = CoachHrSimulation::with('coach')->latest('updated_at')->get();

        return view('coach-hr.simulations.index', [
            'simulations' => $simulations,
            'totals' => $simulations->mapWithKeys(fn ($s) => [$s->id => $simulator->compute($s)['totals']]),
            'area' => 'committee',
        ]);
    }

    public function show(CoachHrSimulation $simulation, CoachHrSimulator $simulator): View
    {
        return view('coach-hr.simulations.show', [
            'sim' => $simulation->load('coach', 'author'),
            'result' => $simulator->compute($simulation),
            'area' => 'committee',
        ]);
    }

    public function pdf(CoachHrSimulation $simulation, CoachHrSimulator $simulator)
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('coach-hr.simulations.pdf', [
            'sim' => $simulation->load('coach'),
            'result' => $simulator->compute($simulation),
        ])->setPaper('a4')->download('simulation-heures-' . \Illuminate\Support\Str::slug($simulation->title) . '.pdf');
    }

    public function csv(CoachHrSimulation $simulation, CoachHrSimulator $simulator)
    {
        $r = $simulator->compute($simulation);
        $h = fn ($m) => number_format($m / 60, 2, ',', '');
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Semaine', 'Du', 'Au', 'Type', 'Créneaux (h)', 'Dates précises (h)', 'Calcul (h)', 'Comptée', 'Heures corrigées', 'Total (h)', 'Jours fériés', 'Note'], ';');
        foreach ($r['weeks'] as $w) {
            fputcsv($out, ['S' . $w['number'], \Illuminate\Support\Carbon::parse($w['monday'])->format('d/m/Y'), \Illuminate\Support\Carbon::parse($w['sunday'])->format('d/m/Y'),
                $w['type'], $h($w['slots']), $h($w['events']), $h($w['computed']), $w['excluded'] ? 'non' : 'oui',
                $w['override'] !== null ? $h($w['override']) : '', $h($w['total']), implode(', ', $w['holidays']), $w['note']], ';');
        }
        fputcsv($out, ['Total', '', '', '', '', '', '', '', '', $h($r['totals']['total']), '', ''], ';');
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="simulation-heures-' . \Illuminate\Support\Str::slug($simulation->title) . '.csv"',
        ]);
    }
}
