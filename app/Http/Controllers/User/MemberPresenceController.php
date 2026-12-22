<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CompetitionAttendance;
use App\Models\CompetitionRide;
use App\Models\Membership;
use App\Models\PlanningSwimmer;
use App\Models\PresenceRecord;
use App\Models\PresenceSession;
use App\Services\PresenceStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes statistiques (saison en cours), pour chaque nageur rattaché au compte :
 *  - par mois : séances proposées (séances ouvertes par les coachs pour ses groupes), présent, absent prévenu (excusé),
 *    absent non prévenu, taux de présence (présent / séances émargées) ;
 *  - total de la saison et moyenne de ses groupes (sans montrer les autres nageurs) ;
 *  - compétitions de la saison : convocations, présences ;
 * et pour la famille : les compétitions où elle a accompagné des nageurs (covoiturage « Je l'emmène »).
 */
class MemberPresenceController extends Controller
{
    public function __invoke(Request $request, PresenceStats $stats): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }

        [$from, $to] = PresenceStats::range('saison');
        $season = Membership::currentSeason();
        $swimmers = PlanningSwimmer::linkedTo($user->id)->with('groups')->orderBy('first_name')->get();

        $history = PresenceRecord::with('session.group')
            ->whereIn('planning_swimmer_id', $swimmers->pluck('id'))
            ->whereHas('session', fn ($q) => $q->whereBetween('date', [$from->toDateString(), $to->toDateString() . ' 23:59:59']))
            ->get()
            ->sortByDesc(fn ($r) => $r->session->date->toDateString() . ($r->session->starts_at ?? ''))
            ->groupBy('planning_swimmer_id');

        $data = $swimmers->mapWithKeys(fn ($s) => [$s->id => self::swimmerStats($s, $history->get($s->id, collect()), $from, $to, $season)]);

        // Accompagnements de la famille : voitures proposées (« Je l'emmène ») pour les compétitions de la saison
        $attendanceIds = CompetitionAttendance::whereIn('planning_swimmer_id', $swimmers->pluck('id'))
            ->whereHas('competition', fn ($q) => $q->where('season', $season))->pluck('id');
        $rides = CompetitionRide::with('competition')->whereIn('driver_attendance_id', $attendanceIds)->get();
        $accompanied = $rides->groupBy('competition_id')->map(fn ($rs) => [
            'competition' => $rs->first()->competition,
            'passengers' => $rs->pluck('passenger_attendance_id')->unique()->count(),
            'legs' => $rs->pluck('leg')->unique()->values()->all(),
        ])->sortBy(fn ($r) => $r['competition']?->starts_on)->values();

        return view('user.presence.index', compact('swimmers', 'history', 'from', 'to', 'data', 'accompanied', 'season'));
    }

    public static function swimmerStats(PlanningSwimmer $swimmer, Collection $records, Carbon $from, Carbon $to, string $season): array
    {
        $groupIds = $swimmer->groups->pluck('id');
        $sessions = PresenceSession::whereIn('planning_group_id', $groupIds)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString() . ' 23:59:59'])->get(['id', 'date']);

        $months = [];
        for ($d = $from->copy()->startOfMonth(); $d->lte($to); $d->addMonth()) {
            $key = $d->format('Y-m');
            $recs = $records->filter(fn ($r) => $r->session->date->format('Y-m') === $key);
            $c = ['present' => $recs->where('status', 'present')->count(), 'absent' => $recs->where('status', 'absent')->count(), 'excuse' => $recs->where('status', 'excuse')->count()];
            $months[$key] = $c + [
                'label' => ucfirst($d->locale('fr')->translatedFormat('F Y')),
                'offered' => $sessions->filter(fn ($s) => $s->date->format('Y-m') === $key)->count(),
                'rate' => PresenceStats::rate($c),
            ];
        }
        $total = ['present' => $records->where('status', 'present')->count(), 'absent' => $records->where('status', 'absent')->count(), 'excuse' => $records->where('status', 'excuse')->count()];
        $missed = $total['absent'] + $total['excuse'];

        // Moyenne des groupes du nageur (tous les nageurs émargés de ces séances)
        $groupCounts = PresenceRecord::whereIn('presence_session_id', $sessions->pluck('id'))->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $competitions = CompetitionAttendance::where('planning_swimmer_id', $swimmer->id)
            ->whereHas('competition', fn ($q) => $q->where('season', $season))->get();

        return [
            'months' => collect($months),
            'total' => $total + [
                'offered' => $sessions->count(),
                'rate' => PresenceStats::rate($total),
                'announced' => $missed ? (int) round($total['excuse'] * 100 / $missed) : null,
            ],
            'groupRate' => PresenceStats::rate(['present' => (int) ($groupCounts['present'] ?? 0), 'absent' => (int) ($groupCounts['absent'] ?? 0), 'excuse' => (int) ($groupCounts['excuse'] ?? 0)]),
            'competitions' => [
                'convoked' => $competitions->count(),
                'confirmed' => $competitions->where('status', 'confirme')->count(),
                'absent' => $competitions->whereIn('status', ['absent', 'forfait'])->count(),
                'pending' => $competitions->where('status', 'convoque')->count(),
            ],
        ];
    }
}
