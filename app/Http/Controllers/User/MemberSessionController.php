<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PlanningSwimmer;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes séances : la liste des séances publiées pour les nageurs du compte, sans calendrier.
 * Tri par date (à venir d'abord, ou plus récentes) ou par type ; filtres nageur, type, période, séances individuelles.
 * Chaque séance montre si elle est faite (et le ressenti) pour chaque nageur.
 */
class MemberSessionController extends Controller
{
    public const SORTS = ['date' => 'Date (prochaines d\'abord)', 'recentes' => 'Date (plus récentes d\'abord)', 'type' => 'Type de séance'];

    public const PERIODS = ['a_venir' => 'À venir et à faire', 'passees' => 'Passées', 'toutes' => 'Toutes'];

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }
        $swimmers = PlanningSwimmer::linkedTo($user->id)->orderBy('first_name')->get();
        $types = collect(TrainingSession::TYPES)->except(TrainingSession::INTERNAL_TYPES);

        $f = [
            'tri' => array_key_exists((string) $request->query('tri'), self::SORTS) ? $request->query('tri') : 'date',
            'periode' => array_key_exists((string) $request->query('periode'), self::PERIODS) ? $request->query('periode') : 'a_venir',
            'type' => $types->has((string) $request->query('type')) ? $request->query('type') : null,
            'nageur' => $swimmers->firstWhere('id', $request->integer('nageur'))?->id,
            'individuelles' => $request->boolean('individuelles'),
        ];

        $list = self::sessions($user, $f);

        return view('user.sessions.index', [
            'swimmers' => $swimmers,
            'types' => $types,
            'filters' => $f,
            'list' => $list,
            'groups' => $f['tri'] === 'type' ? $list->groupBy('type')->sortBy(fn ($v, $k) => array_search($k, array_keys(TrainingSession::TYPES))) : collect(['' => $list]),
            'toDo' => self::toDo($user),
        ]);
    }

    public static function sessions(User $user, array $f): Collection
    {
        $q = TrainingSession::visibleToAccount($user)
            ->with(['swimmers' => fn ($q) => $q->linkedTo($user->id), 'completions'])
            ->withCount('swimmers')
            ->when($f['type'], fn ($q, $t) => $q->where('type', $t))
            ->when($f['nageur'], fn ($q, $id) => $q->whereHas('swimmers', fn ($s) => $s->whereKey($id)));

        // « À venir et à faire » : à partir d'aujourd'hui, plus les séances des 14 derniers jours pas encore faites
        match ($f['periode']) {
            'passees' => $q->whereDate('session_date', '<', today()),
            'a_venir' => $q->whereDate('session_date', '>=', today()->subDays(14)),
            default => null,
        };

        $list = $q->get()
            ->when($f['periode'] === 'a_venir', fn ($c) => $c->filter(fn ($s) => $s->session_date->gte(today()) || ! self::allDone($s)))
            ->when($f['individuelles'], fn ($c) => $c->filter->isIndividual());

        return match ($f['tri']) {
            'recentes' => $list->sortByDesc(fn ($s) => $s->session_date->toDateString() . ($s->starts_at ?? ''))->values(),
            default => $list->sortBy(fn ($s) => $s->session_date->toDateString() . ($s->starts_at ?? ''))->values(),
        };
    }

    /** Tous les nageurs du compte visés par la séance l'ont-ils faite ? */
    public static function allDone(TrainingSession $s): bool
    {
        $done = $s->completions->pluck('planning_swimmer_id');

        return $s->swimmers->isNotEmpty() && $s->swimmers->every(fn ($sw) => $done->contains($sw->id));
    }

    /** Séances individuelles passées (14 derniers jours) ou du jour, pas encore faites : badge du tableau de bord. */
    public static function toDo(User $user): int
    {
        return TrainingSession::visibleToAccount($user)
            ->with(['swimmers' => fn ($q) => $q->linkedTo($user->id), 'completions'])->withCount('swimmers')
            ->whereBetween('session_date', [today()->subDays(14)->toDateString(), today()->toDateString() . ' 23:59:59'])
            ->get()->filter(fn ($s) => $s->isIndividual() && ! self::allDone($s))->count();
    }
}
