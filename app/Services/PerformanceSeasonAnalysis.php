<?php

namespace App\Services;

use App\Models\PlanningSwimmer;
use App\Models\QualificationGrid;
use App\Models\SwimPerformance;
use App\Models\SwimRecord;
use Illuminate\Support\Collection;

/**
 * Analyse des performances d'une saison (1er septembre → 31 août), choix du club du 18/12/2026 :
 *  - seules les COMPÉTITIONS et MEETINGS de la saison comptent (pas les contre-la-montre à l'entraînement) ;
 *  - progression = meilleur temps de la saison comparé au meilleur temps de la SAISON PRÉCÉDENTE,
 *    même épreuve et même bassin ;
 *  - record personnel (RP) = temps plus rapide que tous les temps précédents du nageur (même épreuve, même bassin).
 */
class PerformanceSeasonAnalysis
{
    public const CONTEXTS = ['competition', 'meeting'];

    public const STROKES = ['NL', 'Dos', 'Brasse', 'Pap', '4N'];

    /**
     * @param  array{groupe?: ?int, sexe?: ?string, annee?: ?int, bassin?: ?int}  $f
     */
    public function analyse(string $season, array $f = []): array
    {
        [$from, $to] = CommitteeReport::range($season);
        [$pFrom] = CommitteeReport::range(CommitteeReport::previous($season));

        $swimmers = PlanningSwimmer::with('groups:id,name')
            ->when($f['groupe'] ?? null, fn ($q, $g) => $q->whereHas('groups', fn ($w) => $w->whereKey($g)))
            ->when($f['sexe'] ?? null, fn ($q, $s) => $q->where('gender', $s))
            ->when($f['annee'] ?? null, fn ($q, $y) => $q->where('birth_year', $y))
            ->get()->keyBy('id');

        // Toutes les courses jusqu'à la fin de la saison (l'historique sert aux records personnels)
        $all = SwimPerformance::whereIn('planning_swimmer_id', $swimmers->keys())
            ->whereIn('context', self::CONTEXTS)
            ->whereDate('performed_on', '<=', $to)
            ->when($f['bassin'] ?? null, fn ($q, $b) => $q->where('pool', $b))
            ->with('competition:id,title')
            ->get();
        $this->markPersonalBests($all);

        $season = $all->filter(fn ($p) => $p->performed_on->between($from, $to));
        $previous = $all->filter(fn ($p) => $p->performed_on->between($pFrom, $from->copy()->subSecond()));

        $comparisons = $this->comparisons($season, $previous);

        return [
            'swimmers' => $swimmers,
            'kpis' => $this->kpis($season, $comparisons),
            'kpisPrevious' => $this->kpis($previous, $this->comparisons($previous, $all->filter(fn ($p) => $p->performed_on->lt($pFrom)
                && $p->performed_on->gte($pFrom->copy()->subYear())))),
            'progressed' => $this->progressed($comparisons, $swimmers),
            'notProgressed' => $this->notProgressed($comparisons, $season, $swimmers),
            'inactive' => $swimmers->filter(fn ($s) => $previous->contains('planning_swimmer_id', $s->id) && ! $season->contains('planning_swimmer_id', $s->id))
                ->map(fn ($s) => ['swimmer' => $s, 'last' => $previous->where('planning_swimmer_id', $s->id)->max('performed_on')])
                ->sortByDesc('last')->values(),
            'mostMeets' => $this->mostMeets($season, $swimmers),
            'mostEvents' => $this->mostEvents($season, $swimmers),
            'topGains' => $comparisons->where('gain', '>', 0)->sortByDesc('pct')->values(),
            'versatility' => $this->versatility($season, $swimmers),
            'groups' => $this->byGroup($season, $comparisons, $swimmers),
            'records' => SwimRecord::where('level', 'club')->whereBetween('record_date', [$from->toDateString(), $to->toDateString()])
                ->when($f['bassin'] ?? null, fn ($q, $b) => $q->where('pool', $b))->orderByDesc('record_date')->get(),
            'events' => $season->pluck('event')->unique()->sortBy(fn ($e) => array_search($e, SwimPerformance::EVENTS, true))->values(),
        ];
    }

    /**
     * Adresse de la fiche publique (ranking du club) de chaque nageur qui en a une : id du nageur => URL.
     * Fiche trouvée par le lien du ranking vers la fiche nageur, sinon par prénom + nom + année.
     */
    public function publicProfiles(Collection $swimmers): array
    {
        $rows = \App\Models\ClubRanking::visible()->get(['first_name', 'last_name', 'birth_year', 'planning_swimmer_id']);
        $bySwimmer = $rows->whereNotNull('planning_swimmer_id')->mapWithKeys(fn ($r) => [$r->planning_swimmer_id => $r->slug]);
        $slugs = $rows->map->slug->flip();
        $urls = [];
        foreach ($swimmers as $s) {
            $slug = $bySwimmer[$s->id] ?? \App\Models\ClubRanking::slugFor((string) $s->first_name, (string) $s->last_name, $s->birth_year);
            if (isset($bySwimmer[$s->id]) || isset($slugs[$slug])) {
                $urls[$s->id] = route('club-rankings.profile', $slug);
            }
        }

        return $urls;
    }

    /** « Proches d'une qualification » : nageurs (filtrés) d'une grille, qualifiés ou à moins de $pct %. */
    public function qualification(QualificationGrid $grid, Collection $swimmers, float $pct, ?int $pool): Collection
    {
        $active = $swimmers->filter(fn ($s) => $s->is_active && in_array($s->gender, ['F', 'M'], true) && $s->birth_year);

        return app(QualificationChecker::class)->check($grid, $active->values())
            ->map(function ($l) use ($pct, $pool) {
                $rows = collect($l['results'])->filter(fn ($r) => $r['best_cs'] !== null && (! $pool || $r['pool'] === $pool));
                $l['qualifiedRows'] = $rows->where('qualified', true)->values();
                $l['nearRows'] = $rows->filter(fn ($r) => ! $r['qualified'] && $r['pct'] !== null && $r['pct'] <= $pct)->sortBy('pct')->values();

                return $l;
            })
            ->filter(fn ($l) => $l['qualifiedRows']->isNotEmpty() || $l['nearRows']->isNotEmpty())
            ->sortBy([fn ($a, $b) => $b['qualifiedRows']->count() <=> $a['qualifiedRows']->count(), fn ($a, $b) => ($a['nearRows']->first()['pct'] ?? 99) <=> ($b['nearRows']->first()['pct'] ?? 99)])
            ->values();
    }

    /** Ajoute ->is_pb à chaque course : temps validé plus rapide que tous les précédents (même nageur, épreuve, bassin). */
    private function markPersonalBests(Collection $perfs): void
    {
        $best = [];
        foreach (PerformanceTracker::chronological($perfs) as $p) {
            $key = $p->planning_swimmer_id . '|' . $p->event . '|' . $p->pool;
            $p->is_pb = false;
            if ($p->status !== 'valid' || $p->time_cs === null) {
                continue;
            }
            if (isset($best[$key]) && $p->time_cs < $best[$key]) {
                $p->is_pb = true;
            }
            if (! isset($best[$key]) || $p->time_cs < $best[$key]) {
                $best[$key] = $p->time_cs;
            }
        }
    }

    /** Une ligne par nageur, épreuve et bassin nagés les deux saisons : meilleurs temps, gain (positif = progrès) et %. */
    private function comparisons(Collection $season, Collection $previous): Collection
    {
        $bestOf = fn (Collection $c) => $c->where('status', 'valid')->whereNotNull('time_cs')
            ->groupBy(fn ($p) => $p->planning_swimmer_id . '|' . $p->event . '|' . $p->pool)
            ->map(fn ($g) => $g->sortBy('time_cs')->first());
        $now = $bestOf($season);
        $before = $bestOf($previous);

        return $now->filter(fn ($p, $k) => isset($before[$k]))->map(function ($p, $k) use ($before) {
            $prev = $before[$k];
            $gain = $prev->time_cs - $p->time_cs;

            return [
                'swimmer_id' => $p->planning_swimmer_id, 'event' => $p->event, 'pool' => $p->pool,
                'previous' => $prev->time_cs, 'best' => $p->time_cs, 'gain' => $gain,
                'pct' => round($gain / $prev->time_cs * 100, 2), 'date' => $p->performed_on,
            ];
        })->values();
    }

    private function kpis(Collection $perfs, Collection $comparisons): array
    {
        $valid = $perfs->where('status', 'valid');

        return [
            'swimmers' => $perfs->pluck('planning_swimmer_id')->unique()->count(),
            'meets' => $perfs->map(fn ($p) => $this->meetKey($p))->unique()->count(),
            'starts' => $perfs->count(),
            'pbs' => $valid->where('is_pb', true)->count(),
            'pbPct' => $valid->count() ? round($valid->where('is_pb', true)->count() * 100 / $valid->count(), 1) : null,
            'dsq' => $perfs->where('status', 'dsq')->count(),
            'progress' => $comparisons->isNotEmpty() ? round($comparisons->avg('pct'), 2) : null,
        ];
    }

    private function progressed(Collection $comparisons, Collection $swimmers): Collection
    {
        return $comparisons->groupBy('swimmer_id')->map(function ($rows, $id) use ($swimmers) {
            $improved = $rows->where('gain', '>', 0);

            return $improved->isEmpty() ? null : [
                'swimmer' => $swimmers[$id],
                'improved' => $improved->count(),
                'compared' => $rows->count(),
                'avg' => round($rows->avg('pct'), 2),
                'top' => $improved->sortByDesc('pct')->first(),
            ];
        })->filter()->sortBy([fn ($a, $b) => $b['improved'] <=> $a['improved'], fn ($a, $b) => $b['avg'] <=> $a['avg']])->values();
    }

    private function notProgressed(Collection $comparisons, Collection $season, Collection $swimmers): Collection
    {
        return $comparisons->groupBy('swimmer_id')->map(function ($rows, $id) use ($swimmers, $season) {
            return $rows->where('gain', '>', 0)->isNotEmpty() ? null : [
                'swimmer' => $swimmers[$id],
                'rows' => $rows->sortBy('gain')->values(),
                'last' => $season->where('planning_swimmer_id', $id)->max('performed_on'),
            ];
        })->filter()->sortBy(fn ($r) => $r['swimmer']->last_name)->values();
    }

    private function mostMeets(Collection $season, Collection $swimmers): Collection
    {
        return $season->groupBy('planning_swimmer_id')->map(fn ($g, $id) => [
            'swimmer' => $swimmers[$id],
            'meets' => $g->map(fn ($p) => $this->meetKey($p))->unique()->count(),
            'starts' => $g->count(),
        ])->sortBy([fn ($a, $b) => $b['meets'] <=> $a['meets'], fn ($a, $b) => $b['starts'] <=> $a['starts']])->values();
    }

    private function mostEvents(Collection $season, Collection $swimmers): Collection
    {
        return $season->groupBy('planning_swimmer_id')->map(fn ($g, $id) => [
            'swimmer' => $swimmers[$id],
            'starts' => $g->count(),
            'events' => $g->pluck('event')->unique()->count(),
            'pbs' => $g->where('is_pb', true)->count(),
        ])->sortBy([fn ($a, $b) => $b['starts'] <=> $a['starts'], fn ($a, $b) => $b['events'] <=> $a['events']])->values();
    }

    /** Nombre de courses par nage (NL, Dos, Brasse, Pap, 4N) pour chaque nageur. */
    private function versatility(Collection $season, Collection $swimmers): Collection
    {
        return $season->groupBy('planning_swimmer_id')->map(function ($g, $id) use ($swimmers) {
            $counts = array_fill_keys(self::STROKES, 0);
            foreach ($g as $p) {
                $stroke = explode(' ', (string) $p->event, 2)[1] ?? null;
                if (isset($counts[$stroke])) {
                    $counts[$stroke]++;
                }
            }

            return ['swimmer' => $swimmers[$id], 'counts' => $counts, 'strokes' => count(array_filter($counts))];
        })->sortBy([fn ($a, $b) => $b['strokes'] <=> $a['strokes'], fn ($a, $b) => strcmp($a['swimmer']->last_name, $b['swimmer']->last_name)])->values();
    }

    private function byGroup(Collection $season, Collection $comparisons, Collection $swimmers): Collection
    {
        $groups = $swimmers->flatMap(fn ($s) => $s->groups)->unique('id')->sortBy('name');

        return $groups->map(function ($group) use ($season, $comparisons, $swimmers) {
            $ids = $swimmers->filter(fn ($s) => $s->groups->contains('id', $group->id))->keys();
            $perfs = $season->whereIn('planning_swimmer_id', $ids);
            $valid = $perfs->where('status', 'valid');
            $comp = $comparisons->whereIn('swimmer_id', $ids);

            return [
                'group' => $group,
                'swimmers' => $perfs->pluck('planning_swimmer_id')->unique()->count(),
                'members' => $ids->count(),
                'starts' => $perfs->count(),
                'pbPct' => $valid->count() ? round($valid->where('is_pb', true)->count() * 100 / $valid->count(), 1) : null,
                'progress' => $comp->isNotEmpty() ? round($comp->avg('pct'), 2) : null,
            ];
        })->filter(fn ($r) => $r['starts'] > 0)->values();
    }

    /** Une réunion = une compétition du calendrier, sinon le meeting (nom + date). */
    private function meetKey(SwimPerformance $p): string
    {
        return $p->competition_id ? 'c' . $p->competition_id : 'm' . mb_strtolower(trim((string) $p->meet_name)) . '|' . $p->performed_on->toDateString();
    }
}
