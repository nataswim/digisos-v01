<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\PlanningGroup;
use App\Models\PlanningSwimmer;
use App\Models\PresenceRecord;
use App\Services\PresenceStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Espace coachs → Assiduité : taux de présence par nageur, fréquentation par créneau,
 * tableau mensuel d'un groupe, fiche d'un nageur.
 */
class AssiduityController extends Controller
{
    public function __construct(private PresenceStats $stats)
    {
    }

    /** Vue « nageurs » (par défaut) ou « créneaux ». */
    public function index(Request $request): View
    {
        $period = array_key_exists($request->query('periode'), PresenceStats::PERIODS) ? $request->query('periode') : 'saison';
        [$from, $to] = PresenceStats::range($period);
        $groupId = $request->integer('groupe') ?: null;
        $view = $request->query('vue') === 'creneaux' ? 'creneaux' : 'nageurs';

        $data = [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'groupId' => $groupId,
            'groups' => PlanningGroup::ordered()->get(),
            'vue' => $view,
            'intents' => $this->stats->intentsSummary($from, $to, $groupId),
        ];

        if ($view === 'creneaux') {
            $data['slots'] = $this->stats->bySlot($from, $to, $groupId);
        } else {
            $swimmers = PlanningSwimmer::active()->with('groups')
                ->when($groupId, fn ($q) => $q->whereHas('groups', fn ($g) => $g->where('planning_groups.id', $groupId)))
                ->orderBy('last_name')->orderBy('first_name')
                ->get();
            $data['swimmers'] = $swimmers;
            $data['counts'] = $this->stats->bySwimmer($from, $to, $swimmers->pluck('id'));
        }

        return view('coach.assiduity.index', $data);
    }

    /** Fiche d'assiduité d'un nageur. */
    public function swimmer(Request $request, PlanningSwimmer $swimmer): View
    {
        $period = array_key_exists($request->query('periode'), PresenceStats::PERIODS) ? $request->query('periode') : 'saison';
        [$from, $to] = PresenceStats::range($period);

        return view('coach.assiduity.swimmer', [
            'swimmer' => $swimmer->load('groups'),
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'counts' => $this->stats->bySwimmer($from, $to, collect([$swimmer->id]))->get($swimmer->id),
            'periods' => \App\Support\TrainingDays::periodsFor($swimmer),
            'bySlot' => $this->stats->swimmerBySlot($swimmer, $from, $to),
            'history' => PresenceRecord::with('session.group')
                ->where('planning_swimmer_id', $swimmer->id)
                ->whereHas('session', fn ($q) => $q->whereBetween('date', [$from->toDateString(), $to->toDateString() . ' 23:59:59']))
                ->get()
                ->sortByDesc(fn ($r) => $r->session->date->toDateString() . ($r->session->starts_at ?? ''))
                ->values(),
        ]);
    }

    /** Le coach corrige les jours d'entraînement d'un nageur (choisis d'habitude par la famille). */
    public function days(Request $request, PlanningSwimmer $swimmer): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\PlanningSlot::PERIODS))],
            'slots' => ['nullable', 'array'],
            'slots.*' => ['integer'],
        ]);
        $n = \App\Support\TrainingDays::saveFromForm($swimmer, $data['period'], $data['slots'] ?? [], $request->user());

        return redirect()->to(route('coach.assiduity.swimmer', $swimmer) . '#jours-' . $swimmer->id)
            ->with('success', "Jours d'entraînement de {$swimmer->first_name} enregistrés ({$n} créneau(x) par semaine, " . mb_strtolower(\App\Models\PlanningSlot::PERIODS[$data['period']]) . ').');
    }

    /** Tableau mensuel d'un groupe : nageurs × séances. */
    public function group(Request $request, PlanningGroup $group): View
    {
        try {
            $month = Carbon::createFromFormat('Y-m', (string) $request->query('mois'))->startOfMonth();
        } catch (\Throwable $e) {
            $month = today()->startOfMonth();
        }

        return view('coach.assiduity.group', ['group' => $group, 'month' => $month, 'groups' => PlanningGroup::ordered()->get()]
            + $this->stats->monthGrid($group, $month));
    }
}
