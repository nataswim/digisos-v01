<?php

namespace App\Http\Controllers;

use App\Models\SwimRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page publique « Records » : records du club et records officiels, bassin 25 / 50 m, par catégorie.
 * Sur les records du club : écart avec les records départemental, régional et de France.
 */
class PublicRecordController extends Controller
{
    private const COMPARE = ['departement' => 'Dép.', 'region' => 'Rég.', 'france' => 'France'];

    public function index(Request $request): View
    {
        $level = array_key_exists($request->query('niveau'), SwimRecord::LEVELS) ? $request->query('niveau') : 'club';
        $pool = in_array((int) $request->query('bassin'), [25, 50], true) ? (int) $request->query('bassin') : 25;
        $category = SwimRecord::categoryFrom($request->query('categorie'), $level);

        $records = SwimRecord::where(compact('level', 'pool', 'category'))->with('histories')->get()
            ->sortBy(fn ($r) => SwimRecord::eventOrder($r->event));

        // Références pour comparer les records du club
        $references = collect();
        if ($level === 'club') {
            $references = SwimRecord::whereIn('level', array_keys(self::COMPARE))->where(compact('pool', 'category'))->get()
                ->groupBy(fn ($r) => $r->sex . '|' . $r->event)
                ->map(fn ($g) => $g->keyBy('level'));
        }

        return view('public.records.index', [
            'level' => $level,
            'pool' => $pool,
            'category' => $category,
            'records' => $records->groupBy('sex'),
            'references' => $references,
            'compare' => self::COMPARE,
            'updatedAt' => $records->max('updated_at'),
            'ffnUrl' => SwimRecord::ffnUrl($level, $pool, $category),
            'counts' => SwimRecord::where(compact('pool', 'category'))->selectRaw('level, count(*) as total')->groupBy('level')->pluck('total', 'level'),
            'beatenCount' => self::beatenEvents(self::seasonLabel(today()))->count(),
        ]);
    }

    /** « Records battus cette saison » : records du club établis pendant une saison FFN (16 septembre → 15 septembre). */
    public function beaten(Request $request): View
    {
        $all = self::chains();
        $seasons = $all->flatten(1)->map(fn ($e) => $e['season'])->filter()->unique()->sortDesc()->values();
        $current = self::seasonLabel(today());
        $seasons = $seasons->prepend($current)->unique()->values();
        $season = $seasons->contains($request->query('saison')) ? $request->query('saison') : $current;
        $pool = in_array((int) $request->query('bassin'), [25, 50], true) ? (int) $request->query('bassin') : null;
        $sex = array_key_exists((string) $request->query('sexe'), SwimRecord::SEXES) ? $request->query('sexe') : null;

        $events = self::beatenEvents($season, $all);
        $shown = $events->when($pool, fn ($c) => $c->where('record.pool', $pool))->when($sex, fn ($c) => $c->where('record.sex', $sex))->values();

        return view('public.records.beaten', [
            'season' => $season,
            'seasons' => $seasons,
            'pool' => $pool,
            'sex' => $sex,
            'events' => $shown,
            'stats' => [
                'total' => $events->count(),
                'beaten' => $events->where('previous', '!=', null)->count(),
                'new' => $events->where('previous', null)->count(),
                'F' => $events->where('record.sex', 'F')->count(),
                'M' => $events->where('record.sex', 'M')->count(),
                'swimmers' => $events->map(fn ($e) => $e['swimmers'])->flatten()->unique()->count(),
            ],
            'current' => $current,
        ]);
    }

    /** Saison FFN « 2025-2026 » d'une date (16 septembre → 15 septembre). */
    public static function seasonLabel(\Carbon\CarbonInterface $date): string
    {
        $end = \App\Services\PerformanceRankingSync::seasonOf(\Illuminate\Support\Carbon::parse($date));

        return ($end - 1) . '-' . $end;
    }

    /**
     * Pour chaque record du club : le record actuel puis les anciens records, du plus récent au plus ancien.
     * Chaque élément : time_cs, swimmers (liste), date, season, location, superseded (battu depuis).
     */
    private static function chains(): \Illuminate\Support\Collection
    {
        return SwimRecord::where('level', 'club')->with('histories')->get()->mapWithKeys(function (SwimRecord $r) {
            $item = fn ($x, bool $current) => [
                'record' => $r,
                'time_cs' => (int) $x->time_cs,
                'swimmers' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $x->swimmers)))),
                'date' => $x->record_date,
                'season' => $x->record_date ? self::seasonLabel($x->record_date) : ($x->season ?: null),
                'location' => $x->location,
                'superseded' => ! $current,
            ];
            $chain = collect([$item($r, true)])->concat($r->histories->map(fn ($h) => $item($h, false)))->values();

            return [$r->id => $chain];
        });
    }

    /** Records établis pendant la saison, avec le record qu'ils ont battu (null = nouveau record), du plus récent au plus ancien. */
    private static function beatenEvents(string $season, ?\Illuminate\Support\Collection $chains = null): \Illuminate\Support\Collection
    {
        $out = collect();
        foreach ($chains ?? self::chains() as $chain) {
            foreach ($chain as $i => $e) {
                if ($e['season'] !== $season) {
                    continue;
                }
                $prev = $chain->get($i + 1);
                $out->push($e + ['previous' => $prev, 'gain' => $prev ? $prev['time_cs'] - $e['time_cs'] : null]);
            }
        }

        return $out->sortByDesc(fn ($e) => [$e['date']?->toDateString() ?? '0000', -SwimRecord::eventOrder($e['record']->event)])->values();
    }
}
