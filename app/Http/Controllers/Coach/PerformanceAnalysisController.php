<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\QualificationGrid;
use App\Models\SwimPerformance;
use App\Services\CommitteeReport;
use App\Services\PerformanceSeasonAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Suivi des performances → Analyse de la saison (coachs et administrateurs). */
class PerformanceAnalysisController extends Controller
{
    public function __invoke(Request $request, PerformanceSeasonAnalysis $analysis): View
    {
        return view('coach.performances.analysis', self::data($request, $analysis));
    }

    /** Données de la page (partagées avec la page complète du comité directeur). */
    public static function data(Request $request, PerformanceSeasonAnalysis $analysis): array
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        $f = [
            'groupe' => $request->integer('groupe') ?: null,
            'sexe' => in_array($request->query('sexe'), ['F', 'M'], true) ? $request->query('sexe') : null,
            'annee' => $request->integer('annee') ?: null,
            'bassin' => in_array((int) $request->query('bassin'), [25, 50], true) ? (int) $request->query('bassin') : null,
        ];
        $event = in_array($request->query('epreuve'), SwimPerformance::EVENTS, true) ? $request->query('epreuve') : null;
        $seuil = min(10, max(0.5, (float) str_replace(',', '.', (string) $request->query('seuil', '3'))));

        $data = $analysis->analyse($season, $f);
        $grids = QualificationGrid::ordered()->get(['id', 'name']);
        $grid = $grids->firstWhere('id', $request->integer('grille')) ?? $grids->first();

        $first = SwimPerformance::min('performed_on');
        $seasons = collect([$season, Membership::currentSeason()]);
        if ($first) {
            $y = Carbon::parse($first)->month >= 9 ? Carbon::parse($first)->year : Carbon::parse($first)->year - 1;
            foreach (range($y, (int) substr(Membership::currentSeason(), 0, 4)) as $start) {
                $seasons->push($start . '-' . ($start + 1));
            }
        }

        return $data + [
            'season' => $season,
            'previousSeason' => CommitteeReport::previous($season),
            'seasons' => $seasons->unique()->sortDesc()->values(),
            'filters' => $f,
            'event' => $event,
            'seuil' => $seuil,
            'grids' => $grids,
            'grid' => $grid,
            'qualif' => $grid ? $analysis->qualification($grid, $data['swimmers'], $seuil, $f['bassin']) : collect(),
            'groupes' => PlanningGroup::active()->ordered()->get(['id', 'name']),
            'years' => PlanningSwimmer::whereNotNull('birth_year')->distinct()->orderByDesc('birth_year')->pluck('birth_year'),
        ];
    }
}
