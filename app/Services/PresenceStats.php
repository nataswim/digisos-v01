<?php

namespace App\Services;

use App\Models\PlanningGroup;
use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\PresenceRecord;
use App\Models\PresenceSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calculs d'assiduité (émargement des séances d'entraînement).
 *
 * Taux de présence = séances « présent » / séances émargées (présent + absent + excusé).
 * Une séance où le nageur n'a pas été émargé n'est pas comptée.
 */
class PresenceStats
{
    public const PERIODS = [
        'mois' => 'Ce mois-ci',
        'trimestre' => '3 derniers mois',
        'saison' => 'Saison en cours',
    ];

    /** @return array{0: Carbon, 1: Carbon} */
    public static function range(?string $period): array
    {
        $today = today();

        return match ($period) {
            'mois' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            'trimestre' => [$today->copy()->subMonthsNoOverflow(3)->addDay(), $today->copy()],
            default => [self::seasonStart($today), $today->copy()],
        };
    }

    /** La saison commence le 1er septembre. */
    public static function seasonStart(Carbon $date): Carbon
    {
        $year = $date->month >= 9 ? $date->year : $date->year - 1;

        return Carbon::create($year, 9, 1)->startOfDay();
    }

    /** @param array{present?: int, absent?: int, excuse?: int} $c */
    public static function rate(array $c): ?int
    {
        $total = ($c['present'] ?? 0) + ($c['absent'] ?? 0) + ($c['excuse'] ?? 0);

        return $total ? (int) round(($c['present'] ?? 0) * 100 / $total) : null;
    }

    /**
     * Compteurs par nageur sur la période.
     *
     * @return Collection<int, array{present: int, absent: int, excuse: int, total: int, rate: ?int, last: ?string}>  clé = id du nageur
     */
    public function bySwimmer(Carbon $from, Carbon $to, ?Collection $swimmerIds = null): Collection
    {
        $rows = self::classifiedRecords($from, $to, fn ($q) => $q->when($swimmerIds, fn ($q) => $q->whereIn('presence_records.planning_swimmer_id', $swimmerIds)));

        return $rows->groupBy('swimmer_id')->map(function ($lignes) {
            $counted = $lignes->where('kind', 'count');
            $c = ['present' => 0, 'absent' => 0, 'excuse' => 0];
            foreach ($counted->countBy('status') as $status => $n) {
                $c[$status] = $n;
            }

            return $c + [
                'total' => array_sum($c),
                'rate' => self::rate($c),
                'extra' => $lignes->where('kind', 'extra')->count(),
                'last' => $lignes->where('status', 'present')->max('date'),
            ];
        });
    }

    /**
     * Présences de la période avec leur classement selon les jours d'entraînement du nageur (App\Support\TrainingDays) :
     * kind = 'count' (compte dans le taux), 'extra' (venu en plus, bonus) ou 'ignore' (absent un jour qui n'est pas le sien).
     */
    public static function classifiedRecords(Carbon $from, Carbon $to, ?callable $scope = null): Collection
    {
        $q = PresenceRecord::query()
            ->join('presence_sessions', 'presence_sessions.id', '=', 'presence_records.presence_session_id')
            ->leftJoin('planning_slots', 'planning_slots.id', '=', 'presence_sessions.planning_slot_id')
            ->whereBetween('presence_sessions.date', [$from->toDateString(), $to->toDateString() . ' 23:59:59']);
        if ($scope) {
            $scope($q);
        }
        $rows = $q->get([
            'presence_records.planning_swimmer_id as swimmer_id', 'presence_records.status',
            'presence_sessions.id as session_id', 'presence_sessions.date', 'presence_sessions.planning_slot_id as slot_id',
            'presence_sessions.planning_group_id as group_id', 'planning_slots.period',
        ]);
        $days = \App\Support\TrainingDays::for($rows->pluck('swimmer_id'));

        return $rows->map(function ($r) use ($days) {
            $r->date = substr((string) $r->date, 0, 10);
            $r->kind = $days->classify((int) $r->swimmer_id, $r->slot_id ? (int) $r->slot_id : null, $r->period, $r->status);

            return $r;
        });
    }

    /**
     * Fréquentation par créneau : nombre de séances, présents en moyenne, taux.
     *
     * @return Collection<int, array>
     */
    public function bySlot(Carbon $from, Carbon $to, ?int $groupId = null): Collection
    {
        $sessions = PresenceSession::with(['slot.group', 'group'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString() . ' 23:59:59'])
            ->when($groupId, fn ($q) => $q->where('planning_group_id', $groupId))
            ->get();
        // Les absences un jour qui n'est pas celui du nageur ne comptent pas ; une venue en plus compte comme présence au créneau
        $records = self::classifiedRecords($from, $to, fn ($q) => $q->whereIn('presence_sessions.id', $sessions->pluck('id')))
            ->where('kind', '!=', 'ignore')->groupBy('session_id');
        foreach ($sessions as $s) {
            $rs = $records->get($s->id, collect());
            $s->present_count = $rs->where('status', 'present')->count();
            $s->absent_count = $rs->where('status', 'absent')->count();
            $s->excuse_count = $rs->where('status', 'excuse')->count();
        }

        return $sessions
            ->groupBy(fn ($s) => $s->planning_slot_id ?? 'extra')
            ->map(function (Collection $seances, $key) {
                $first = $seances->first();
                $c = [
                    'present' => (int) $seances->sum('present_count'),
                    'absent' => (int) $seances->sum('absent_count'),
                    'excuse' => (int) $seances->sum('excuse_count'),
                ];

                return [
                    'key' => $key,
                    'slot' => $key === 'extra' ? null : $first->slot,
                    'label' => $key === 'extra' ? 'Séances supplémentaires' : ($first->group?->name ?? 'Groupe supprimé'),
                    'when' => $key === 'extra' ? '' : (($first->slot?->day_name ?? '') . ' ' . $first->time_range),
                    'sessions' => $seances->count(),
                    'average' => $seances->count() ? round($c['present'] / $seances->count(), 1) : 0,
                    'rate' => self::rate($c),
                ] + $c;
            })
            ->sortBy(fn ($r) => [$r['key'] === 'extra' ? 9 : ($r['slot']?->day_of_week ?? 8), $r['slot']?->starts_at ?? ''])
            ->values();
    }

    /**
     * Tableau mensuel d'un groupe : séances du mois × nageurs.
     *
     * @return array{sessions: Collection, swimmers: Collection, cells: array, totals: array}
     */
    public function monthGrid(PlanningGroup $group, Carbon $month): array
    {
        $sessions = PresenceSession::with('records')
            ->where('planning_group_id', $group->id)
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString() . ' 23:59:59'])
            ->orderBy('date')->orderBy('starts_at')
            ->get();

        $cells = [];
        $kinds = [];
        $days = \App\Support\TrainingDays::for($sessions->flatMap->records->pluck('planning_swimmer_id'));
        $periods = PlanningSlot::whereIn('id', $sessions->pluck('planning_slot_id')->filter())->pluck('period', 'id');
        foreach ($sessions as $session) {
            foreach ($session->records as $record) {
                $kind = $days->classify($record->planning_swimmer_id, $session->planning_slot_id, $periods[$session->planning_slot_id] ?? null, $record->status);
                // « off » : absent un jour qui n'est pas le sien (ne compte pas) ; « extra » : venu en plus
                $cells[$record->planning_swimmer_id][$session->id] = $kind === 'ignore' ? 'off' : $record->status;
                $kinds[$record->planning_swimmer_id][$session->id] = $kind;
            }
        }

        $swimmers = $group->swimmers()->where('is_active', true)->get()
            ->concat(PlanningSwimmer::whereIn('id', array_keys($cells))->get())
            ->unique('id')
            ->sortBy(fn ($s) => mb_strtolower($s->last_name . ' ' . $s->first_name))
            ->values();

        $totals = [];
        foreach ($swimmers as $swimmer) {
            $counted = array_filter($cells[$swimmer->id] ?? [], fn ($v, $sid) => ($kinds[$swimmer->id][$sid] ?? 'count') === 'count', ARRAY_FILTER_USE_BOTH);
            $c = array_count_values($counted);
            $extra = count(array_filter($kinds[$swimmer->id] ?? [], fn ($k) => $k === 'extra'));
            $totals[$swimmer->id] = ['present' => $c['present'] ?? 0, 'total' => array_sum($c), 'rate' => self::rate($c), 'extra' => $extra];
        }

        return compact('sessions', 'swimmers', 'cells', 'totals', 'kinds');
    }

    /**
     * Fréquentation d'un nageur par créneau sur la période.
     *
     * @return Collection<int, array>
     */
    public function swimmerBySlot(PlanningSwimmer $swimmer, Carbon $from, Carbon $to): Collection
    {
        $days = \App\Support\TrainingDays::for([$swimmer->id]);

        return PresenceRecord::with('session.slot', 'session.group')
            ->where('planning_swimmer_id', $swimmer->id)
            ->whereHas('session', fn ($q) => $q->whereBetween('date', [$from->toDateString(), $to->toDateString() . ' 23:59:59']))
            ->get()
            // Absent un jour qui n'est pas le sien : ne compte pas
            ->reject(fn ($r) => $days->classify($swimmer->id, $r->session->planning_slot_id, $r->session->slot?->period, $r->status) === 'ignore')
            ->groupBy(fn ($r) => $r->session->planning_slot_id ?? 'extra')
            ->map(function (Collection $records, $key) use ($days, $swimmer) {
                $session = $records->first()->session;
                $c = $records->countBy('status')->all();
                $habitual = $key === 'extra' || $days->expects($swimmer->id, (int) $key, $session->slot?->period);

                return [
                    'label' => ($key === 'extra' ? 'Séances supplémentaires' : (($session->slot?->day_name ?? '') . ' ' . $session->time_range . ' · ' . ($session->group?->name ?? '')))
                        . ($habitual ? '' : ' (en plus)'),
                    'order' => $key === 'extra' ? 99 : ($session->slot?->day_of_week ?? 98),
                    'present' => $c['present'] ?? 0,
                    'absent' => $c['absent'] ?? 0,
                    'excuse' => $c['excuse'] ?? 0,
                    'rate' => $habitual ? self::rate($c) : null,
                ];
            })
            ->sortBy('order')
            ->values();
    }

    /**
     * Annonces des familles comparées à l'appel du coach (séances de créneaux émargées sur la période) :
     * taux de réponse, absences annoncées, annoncés absents mais venus, confirmés mais absents, absences non annoncées.
     */
    public function intentsSummary(Carbon $from, Carbon $to, ?int $groupId = null): array
    {
        $records = \App\Models\PresenceRecord::query()
            ->join('presence_sessions', 'presence_sessions.id', '=', 'presence_records.presence_session_id')
            ->whereNotNull('presence_sessions.planning_slot_id')
            ->whereBetween('presence_sessions.date', [$from->toDateString(), $to->toDateString() . ' 23:59:59'])
            ->when($groupId, fn ($q) => $q->where('presence_sessions.planning_group_id', $groupId))
            ->get(['presence_records.planning_swimmer_id', 'presence_records.status', 'presence_sessions.planning_slot_id', 'presence_sessions.date']);
        // Pas leur jour d'entraînement : ni attendus, ni comptés
        $days = \App\Support\TrainingDays::for($records->pluck('planning_swimmer_id'));
        $periods = PlanningSlot::whereIn('id', $records->pluck('planning_slot_id')->unique())->pluck('period', 'id');
        $records = $records->filter(fn ($r) => $days->expects((int) $r->planning_swimmer_id, (int) $r->planning_slot_id, $periods[$r->planning_slot_id] ?? null))->values();

        $intents = \App\Models\PresenceIntent::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('planning_slot_id', $records->pluck('planning_slot_id')->unique())
            ->get()->keyBy(fn ($i) => $i->planning_slot_id . '|' . $i->date->toDateString() . '|' . $i->planning_swimmer_id);

        $c = ['records' => $records->count(), 'answered' => 0, 'announced_absent' => 0, 'absent_but_came' => 0, 'confirmed_but_absent' => 0, 'unannounced_absences' => 0];
        foreach ($records as $r) {
            $intent = $intents->get($r->planning_slot_id . '|' . substr((string) $r->date, 0, 10) . '|' . $r->planning_swimmer_id);
            if ($intent) {
                $c['answered']++;
            }
            if ($intent?->status === 'absent') {
                $c['announced_absent']++;
                if ($r->status === 'present') {
                    $c['absent_but_came']++;
                }
            } elseif ($intent?->status === 'present' && $r->status !== 'present') {
                $c['confirmed_but_absent']++;
            }
            if (! $intent && $r->status !== 'present') {
                $c['unannounced_absences']++;
            }
        }
        $c['answer_rate'] = $c['records'] ? (int) round($c['answered'] / $c['records'] * 100) : null;

        return $c;
    }
}
