<?php

namespace App\Http\Controllers;

use App\Models\ClubRanking;
use App\Models\PlanningSwimmer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Ranking du club — consultation, réservée aux comptes connectés (tous les rôles).
 * Données importées d'extraNat par les administrateurs ; nageurs masqués exclus ; points FFN non affichés.
 */
class ClubRankingController extends Controller
{
    /** Nombre de nageurs par épreuve dans la vue « tous les temps » (sauf épreuve choisie : tous). */
    private const TOP = 10;

    public function index(Request $request): View
    {
        $seasons = ClubRanking::visible()->distinct()->orderByDesc('season')->pluck('season');
        $view = $request->query('vue') === 'historique' ? 'historique' : 'saison';
        $sex = array_key_exists($request->query('sexe'), ClubRanking::SEXES) ? $request->query('sexe') : null;
        $pool = in_array((int) $request->query('bassin'), [25, 50], true) ? (int) $request->query('bassin') : 25;
        $season = $seasons->contains((int) $request->query('saison')) ? (int) $request->query('saison') : $seasons->first();

        // Sexe par défaut : le premier qui a des données pour ce choix
        if (! $sex) {
            $sex = ClubRanking::visible()->where('pool', $pool)->when($view === 'saison', fn ($q) => $q->where('season', $season))
                ->orderBy('sex')->value('sex') ?? 'F';
        }

        $base = ClubRanking::visible()->where('sex', $sex)->where('pool', $pool)
            ->when($view === 'saison', fn ($q) => $q->where('season', $season));

        $events = (clone $base)->distinct()->pluck('event')->sortBy(fn ($e) => ClubRanking::eventOrder($e))->values();
        $event = $events->contains($request->query('epreuve')) ? $request->query('epreuve') : null;

        $rows = (clone $base)->when($event, fn ($q) => $q->where('event', $event))
            ->orderBy('time_cs')->orderBy('swum_on')->get();

        $tables = $rows->groupBy('event')
            ->sortBy(fn ($g, $e) => ClubRanking::eventOrder($e))
            ->map(function (Collection $group) use ($view, $event) {
                if ($view === 'historique') {
                    // Meilleur temps de chaque nageur, toutes saisons confondues
                    $group = $group->unique(fn ($r) => ClubRanking::normalize($r->last_name) . '|' . ClubRanking::normalize($r->first_name) . '|' . $r->birth_year)->values();

                    return $event ? $group : $group->take(self::TOP);
                }

                return $group->values();
            });

        // Nombre de nageurs classés par saison (tous sexes et bassins)
        $perSeason = ClubRanking::visible()->select('season', 'last_name', 'first_name', 'birth_year')->distinct()->get()
            ->countBy('season')->sortKeysDesc();

        return view('club-rankings.index', [
            'seasons' => $seasons, 'season' => $season, 'view' => $view, 'sex' => $sex, 'pool' => $pool,
            'events' => $events, 'event' => $event, 'tables' => $tables, 'perSeason' => $perSeason,
            'top' => self::TOP, 'performanceLinks' => $this->performanceLinks($request->user(), $rows->pluck('planning_swimmer_id')),
        ]);
    }

    /** Fiche d'un nageur : ses temps saison par saison, ses meilleurs temps et le lien vers ses performances. */
    public function swimmer(Request $request): View
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['nullable', 'string', 'max:100'],
            'annee' => ['nullable', 'integer'],
        ]);

        $rows = ClubRanking::visible()->ofSwimmer($data['nom'], (string) ($data['prenom'] ?? ''), $data['annee'] ?? null)
            ->orderBy('season')->get();
        abort_if($rows->isEmpty(), 404);

        // Par bassin : une ligne par épreuve, une colonne par saison
        $pools = $rows->groupBy('pool')->sortKeys()->map(fn ($poolRows) => [
            'seasons' => $poolRows->pluck('season')->unique()->sort()->values(),
            'events' => $poolRows->groupBy('event')->sortBy(fn ($g, $e) => ClubRanking::eventOrder($e))
                ->map(fn ($g) => ['bySeason' => $g->keyBy('season'), 'best' => $g->sortBy('time_cs')->first()]),
        ]);

        $first = $rows->first();
        $links = $this->performanceLinks($request->user(), $rows->pluck('planning_swimmer_id'));
        $swimmerId = $rows->pluck('planning_swimmer_id')->filter()->first();

        return view('club-rankings.swimmer', [
            'first' => $first, 'pools' => $pools, 'rows' => $rows,
            'performanceUrl' => $swimmerId ? ($links[$swimmerId] ?? null) : null,
            'hasSheet' => (bool) $swimmerId,
        ]);
    }

    /**
     * Lien « voir ses performances » pour chaque fiche nageur que le visiteur a le droit de consulter :
     * coachs et administrateurs → fiche de l'espace coachs ; familles → « Mes performances » de leur enfant.
     */
    private function performanceLinks(?User $user, Collection $swimmerIds): array
    {
        $ids = $swimmerIds->filter()->unique()->values();
        if (! $user || $ids->isEmpty()) {
            return [];
        }

        if (Gate::forUser($user)->allows('access-coach')) {
            return $ids->mapWithKeys(fn ($id) => [$id => route('coach.performances.swimmer', $id)])->all();
        }

        return PlanningSwimmer::linkedTo($user->id)->whereIn('id', $ids)->pluck('id')
            ->mapWithKeys(fn ($id) => [$id => route('user.performances.index', ['nageur' => $id])])->all();
    }
}
