<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\PlanningGroup;
use App\Models\TrainingSession;
use App\Support\CsvFile;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Séances sous forme de tableau : période libre, filtres, tri, totaux,
 * actions groupées (publier, brouillon, export JSON) et export CSV de la liste.
 */
class TrainingTableController extends Controller
{
    public const PERIODS = ['semaine' => 'Cette semaine', 'mois' => 'Ce mois', 'mois-precedent' => 'Mois précédent', 'saison' => 'Saison'];

    public const SORTS = ['date' => 'session_date', 'type' => 'type', 'titre' => 'title', 'nageurs' => 'swimmers_count', 'volume' => 'volume', 'statut' => 'status'];

    public function index(Request $request): View
    {
        $f = $this->filters($request);
        $query = $this->query($f);

        $all = (clone $query)->get(['type', 'total_distance', 'total_duration']);
        $totals = [
            'count' => $all->count(),
            'km' => round($all->where('type', 'natation')->sum('total_distance') / 1000, 1),
            'hours' => round($all->where('type', '!=', 'natation')->sum('total_duration') / 60, 1),
        ];

        return view('coach.training.table', [
            'sessions' => $this->sorted($query, $f)->with('groups')->paginate(50)->withQueryString(),
            'f' => $f,
            'totals' => $totals,
            'groups' => PlanningGroup::ordered()->get(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $f = $this->filters($request);
        $rows = $this->sorted($this->query($f), $f)->with('groups')->get()->map(fn (TrainingSession $s) => [
            $s->session_date->format('d/m/Y'), TrainingSession::TYPES[$s->type][0], $s->title, $s->objective,
            $s->groups->pluck('name')->implode(', '), $s->swimmers_count,
            $s->isSwim() ? $s->total_distance : null, $s->total_duration, TrainingSession::STATUSES[$s->status] ?? $s->status,
        ])->all();

        return CsvFile::download('cnbb-seances-' . $f['du']->format('Y-m-d') . '-au-' . $f['au']->format('Y-m-d') . '.csv',
            ['Date', 'Type', 'Titre', 'Objectif', 'Groupes', 'Nageurs', 'Distance (m)', 'Durée (min)', 'Statut'], $rows);
    }

    /** Actions sur les séances cochées. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer'],
            'action' => ['required', 'in:publier,brouillon,exporter'],
        ], ['ids.required' => 'Cochez au moins une séance.']);

        if ($data['action'] === 'exporter') {
            return redirect()->route('coach.transfer.sessions', ['ids' => $data['ids']]);
        }

        $sessions = TrainingSession::whereIn('id', $data['ids'])->withCount('swimmers')->get();
        $done = 0;
        $skipped = [];
        foreach ($sessions as $s) {
            if ($data['action'] === 'brouillon') {
                if ($s->isPublished()) {
                    $s->update(['status' => 'draft', 'updated_by' => $request->user()->id]);
                    $done++;
                }
                continue;
            }
            if ($s->isPublished()) {
                continue;
            }
            if ($s->isInternal()) {
                $skipped[] = "« {$s->title} » (réservée aux coachs)";
                continue;
            }
            if (! $s->swimmers_count) {
                $skipped[] = "« {$s->title} » (aucun nageur)";
                continue;
            }
            $s->update(['status' => 'published', 'published_at' => $s->published_at ?? now(), 'updated_by' => $request->user()->id]);
            $s->notifyPublished();
            $done++;
        }

        $message = $data['action'] === 'publier' ? "{$done} séance(s) publiée(s)." : "{$done} séance(s) repassée(s) en brouillon.";
        $back = back()->with('success', $message);

        return $skipped ? $back->with('error', 'Non publiées : ' . implode(', ', $skipped) . '.') : $back;
    }

    // ------------------------------------------------------------------

    private function filters(Request $request): array
    {
        $period = array_key_exists($request->query('periode'), self::PERIODS) ? $request->query('periode') : null;
        $du = $this->date($request->query('du'));
        $au = $this->date($request->query('au'));
        if (! $du && ! $au && ! $period) {
            $period = 'mois';
        }
        if ($period) {
            [$du, $au] = $this->range($period);
        }
        $du ??= $au?->copy()->subMonth() ?? today()->startOfMonth();
        $au ??= $du->copy()->addMonth();
        if ($au->lt($du)) {
            [$du, $au] = [$au, $du];
        }
        $sort = array_key_exists($request->query('tri'), self::SORTS) ? $request->query('tri') : 'date';

        return [
            'periode' => $period, 'du' => $du, 'au' => $au,
            'type' => array_key_exists($request->query('type'), TrainingSession::TYPES) ? $request->query('type') : null,
            'groupe' => $request->integer('groupe') ?: null,
            'statut' => array_key_exists($request->query('statut'), TrainingSession::STATUSES) ? $request->query('statut') : null,
            'q' => trim(mb_substr((string) $request->query('q'), 0, 100)),
            'tri' => $sort,
            'sens' => $request->query('sens') === 'desc' ? 'desc' : 'asc',
        ];
    }

    private function query(array $f): Builder
    {
        return TrainingSession::query()->withCount('swimmers')
            ->whereDate('session_date', '>=', $f['du']->toDateString())
            ->whereDate('session_date', '<=', $f['au']->toDateString())
            ->when($f['type'], fn ($q, $t) => $q->where('type', $t))
            ->when($f['statut'], fn ($q, $s) => $q->where('status', $s))
            ->when($f['groupe'], fn ($q, $g) => $q->whereHas('groups', fn ($w) => $w->where('planning_groups.id', $g)))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%' . $f['q'] . '%')->orWhere('objective', 'like', '%' . $f['q'] . '%')));
    }

    private function sorted(Builder $query, array $f): Builder
    {
        $dir = $f['sens'];
        match ($f['tri']) {
            'volume' => $query->orderBy('total_distance', $dir)->orderBy('total_duration', $dir),
            'date' => $query->orderBy('session_date', $dir)->orderBy('starts_at', $dir),
            default => $query->orderBy(self::SORTS[$f['tri']], $dir)->orderBy('session_date'),
        };

        return $query->orderBy('id');
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(string $period): array
    {
        $today = today();

        return match ($period) {
            'semaine' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()->startOfDay()],
            'mois-precedent' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            // Saison sportive : du 1er septembre au 31 août
            'saison' => [$start = Carbon::create($today->month >= 9 ? $today->year : $today->year - 1, 9, 1), $start->copy()->addYear()->subDay()],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()->startOfDay()],
        };
    }

    private function date(?string $value): ?Carbon
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
