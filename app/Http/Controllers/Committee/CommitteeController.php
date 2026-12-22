<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeView;
use App\Models\Membership;
use App\Services\CommitteeReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace comité directeur : bilans chiffrés des données du site, par saison.
 * Accès : administrateurs et comptes autorisés par l'admin (Gate « access-committee »).
 * Des chiffres, sans donnée financière. Noms d'adhérents : « Liste des adhérents » (nom complet, sans coordonnées,
 * décision du club du 16/12/2026) et nageurs par compétition.
 */
class CommitteeController extends Controller
{
    /** Liens rapides vers les pages publiques utiles au comité (tableau de bord et menu). */
    public const LINKS = [
        ['Bénévoles et encadrement', 'fa-people-group', 'team.index'],
        ['Partenaires club', 'fa-handshake', 'partners.index'],
        ['Records', 'fa-medal', 'records.index'],
        ['Classement par saison', 'fa-ranking-star', 'club-rankings.index'],
        ['Documents', 'fa-folder-open', 'ebook.index'],
    ];

    /** Pages « Travail du comité » (sous-menu commun). Les routes absentes (lots suivants) sont ignorées. */
    public const WORK = [
        'committee.projects.index' => ['Projets', 'fa-diagram-project'],
        'committee.meetings.index' => ['Réunions', 'fa-people-roof'],
        'committee.decisions.index' => ['Décisions', 'fa-gavel'],
        'committee.polls.index' => ['Votes en ligne', 'fa-check-to-slot'],
        'committee.tasks.index' => ['Actions', 'fa-list-check'],
        'committee.volunteers.index' => ['Fiches bénévoles', 'fa-id-badge'],
        'committee.suggestions.index' => ['Suggestions', 'fa-lightbulb'],
        'committee.documents.index' => ['Documents', 'fa-folder-open'],
        'committee.treasury.index' => ['Trésorerie', 'fa-coins'],
        'committee.deadlines.index' => ['Échéancier', 'fa-calendar-day'],
        'committee.ag.index' => ['Assemblée générale', 'fa-users-rectangle'],
        'committee.discussion.index' => ['Discussion', 'fa-comments'],
        'committee.hr.index' => ['Heures des coachs', 'fa-user-clock'],
    ];

    /** Routes qui rendent actif un lien du « Travail du comité » (la Trésorerie regroupe synthèse, dépenses, recettes, devis). */
    public static function workPatterns(string $route): array
    {
        return $route === 'committee.treasury.index'
            ? ['committee.treasury.*', 'committee.spending.*']
            : [\Illuminate\Support\Str::beforeLast($route, '.') . '.*'];
    }

    public const PAGES = [
        'dashboard' => ['Tableau de bord', 'fa-gauge-high'],
        'members' => ['Adhérents et licences', 'fa-address-book'],
        'roster' => ['Liste des adhérents', 'fa-users'],
        'sport' => ['Sportif / compétition', 'fa-trophy'],
        'performances' => ['Analyse des performances', 'fa-chart-line'],
        'swimmers' => ['Nageurs par compétition', 'fa-person-swimming'],
        'attendance' => ['Assiduité', 'fa-clipboard-check'],
        'club' => ['Vie du club et site', 'fa-globe'],
    ];

    public function __construct(private CommitteeReport $report) {}

    /** Mode d'emploi de l'espace (membres du comité et admins seulement, comme tout l'espace). */
    public function guide(Request $request): View
    {
        return view('committee.guide', [
            'membership' => $request->user()->committeeMembership,
            'hrAccess' => \App\Support\CoachHr::canViewAll($request->user()),
            'isAdmin' => $request->user()->hasRole('admin'),
        ]);
    }

    public function dashboard(Request $request): View
    {
        $me = $request->user()->id;

        return $this->page($request, 'dashboard', fn ($s) => ['data' => $this->report->overview($s), 'work' => [
            'meeting' => \App\Models\CommitteeMeeting::upcoming()->with(['attendances' => fn ($q) => $q->where('user_id', $me)])->withCount('agendaItems')->first(),
            'tasks' => \App\Models\CommitteeTask::open()->where('assignee_id', $me)->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->limit(5)->get(),
            'late' => \App\Models\CommitteeTask::open()->whereNotNull('due_on')->where('due_on', '<', today()->toDateString())->count(),
            'profile' => \App\Models\VolunteerProfile::where('user_id', $me)->first(),
            'deadlines' => \App\Models\CommitteeDeadline::pending()->orderBy('due_on')->get()->filter(fn ($d) => in_array($d->state(), ['late', 'soon'], true))->values(),
            'critical' => \App\Models\CommitteeSuggestion::where('type', 'critique')->whereIn('status', ['new', 'study', 'action'])->count(),
            'projects' => \App\Models\CommitteeProject::where('status', '!=', 'termine')->with('tasks:id,committee_project_id,status')->orderBy('event_date')->get(),
            'polls' => \App\Models\CommitteePoll::open()->whereDoesntHave('votes', fn ($q) => $q->where('user_id', $me))->orderBy('closes_at')->get(),
        ], 'access' => $this->accessList()]);
    }

    /**
     * Qui a accès à l'espace et avec quels droits : membres du comité (fonction, accès RH, budget des dépenses)
     * et administrateurs du site (accès complet). Nom et fonction seulement, pas de coordonnées.
     */
    private function accessList(): \Illuminate\Support\Collection
    {
        $order = array_flip(array_keys(\App\Models\CommitteeMember::FUNCTIONS));
        $members = \App\Models\CommitteeMember::with(['user.role', 'grantor'])->get()->filter(fn ($m) => $m->user);
        $adminRole = \App\Models\Role::where('slug', 'admin')->value('id');
        $admins = $adminRole ? \App\Models\User::with('role')->where('role_id', $adminRole)->whereNotIn('id', $members->pluck('user_id'))->get() : collect();
        $budget = \App\Http\Controllers\Committee\SpendingController::BUDGET_FUNCTIONS;

        $row = fn (\App\Models\User $u, ?\App\Models\CommitteeMember $m) => [
            'name' => $u->display_name,
            'function' => $m?->function_label ?? 'Administrateur du site',
            'role' => $u->role?->display_name ?: $u->role?->name,
            'active' => $u->status === 'active',
            'admin' => $u->hasRole('admin'),
            'hr' => $u->hasRole('admin') || (bool) $m?->hr_access,
            'budget' => $u->hasRole('admin') || in_array($m?->function, $budget, true),
            'since' => $m?->created_at,
            'grantor' => $m?->grantor?->display_name,
            'sort' => sprintf('%d %02d %s', $m ? 0 : 1, $m ? ($order[$m->function] ?? 99) : 0, \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($u->last_name . ' ' . $u->first_name))),
        ];

        return $members->map(fn ($m) => $row($m->user, $m))
            ->concat($admins->map(fn ($u) => $row($u, null)))
            ->sortBy('sort')->values();
    }

    public function members(Request $request): View
    {
        return $this->page($request, 'members', fn ($s) => ['data' => $this->report->members($s)]);
    }

    /**
     * Liste des adhérents de la saison (tous les membres du comité) : nom complet, année de naissance, catégorie,
     * situation, statut, groupes, licence FFN, compte sur le site, commune. Jamais d'adresse, téléphone, e-mail,
     * date de naissance complète, responsables légaux, observations ni montants. Pas d'export (impression seulement).
     */
    public function roster(Request $request): View
    {
        return $this->page($request, 'roster', function ($season) use ($request) {
            $f = [
                'q' => trim((string) $request->query('q', '')),
                'categorie' => $request->integer('categorie') ?: null,
                'statut' => array_key_exists((string) $request->query('statut'), Membership::STATUSES) ? $request->query('statut') : null,
                'groupe' => $request->integer('groupe') ?: null,
                'licence' => in_array($request->query('licence'), ['oui', 'non'], true) ? $request->query('licence') : null,
                'compte' => in_array($request->query('compte'), ['oui', 'non'], true) ? $request->query('compte') : null,
            ];

            $all = Membership::where('season', $season)
                ->with(['member.swimmer.groups', 'member.swimmer.users:id', 'member.users:id', 'category'])
                ->get()
                ->sortBy(fn ($m) => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($m->member->last_name . ' ' . $m->member->first_name)))
                ->values();
            $licenses = \App\Support\MemberLicenses::forMemberships($season, $all);

            $rows = $all->map(fn ($m) => [
                'm' => $m,
                'name' => trim($m->member->first_name . ' ' . mb_strtoupper((string) $m->member->last_name)),
                'year' => $m->member->birth_date?->year,
                'minor' => $m->member->isMinor($season),
                'groups' => $m->member->swimmer?->groups ?? collect(),
                'license' => $licenses[$m->id] ?? null,
                'account' => ($m->member->swimmer ? $m->member->swimmer->users : $m->member->users)->isNotEmpty(),
            ]);

            $active = $rows->filter(fn ($r) => $r['m']->status !== 'abandon');
            $stats = [
                'total' => $active->count(),
                'nouveaux' => $active->filter(fn ($r) => $r['m']->situation === 'nouveau')->count(),
                'renouvellements' => $active->filter(fn ($r) => $r['m']->situation !== 'nouveau')->count(),
                'licencies' => $active->filter(fn ($r) => $r['license'])->count(),
                'mineurs' => $active->filter(fn ($r) => $r['minor'])->count(),
                'majeurs' => $active->reject(fn ($r) => $r['minor'])->count(),
                'comptes' => $active->filter(fn ($r) => $r['account'])->count(),
                'abandons' => $rows->count() - $active->count(),
            ];

            $q = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($f['q']));
            $rows = $rows
                ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($r['name'])), $q)))
                ->when($f['categorie'], fn ($c, $v) => $c->filter(fn ($r) => $r['m']->member_category_id === $v))
                ->when($f['statut'], fn ($c, $v) => $c->filter(fn ($r) => $r['m']->status === $v))
                ->when($f['groupe'], fn ($c, $v) => $c->filter(fn ($r) => $r['groups']->contains('id', $v)))
                ->when($f['licence'], fn ($c, $v) => $c->filter(fn ($r) => (bool) $r['license'] === ($v === 'oui')))
                ->when($f['compte'], fn ($c, $v) => $c->filter(fn ($r) => $r['account'] === ($v === 'oui')))
                ->values();

            return [
                'rows' => $rows,
                'stats' => $stats,
                'filters' => $f,
                'categories' => \App\Models\MemberCategory::ordered()->get(),
                'groups' => \App\Models\PlanningGroup::active()->ordered()->get(),
            ];
        });
    }

    public function sport(Request $request): View
    {
        return $this->page($request, 'sport', fn ($s) => [
            'data' => $this->report->sport($s),
            // Analyse des performances (compétitions et meetings, progression par rapport à la saison précédente)
            'perf' => app(\App\Services\PerformanceSeasonAnalysis::class)->analyse($s),
        ]);
    }

    /**
     * Analyse des performances : même page complète que les coachs, noms complets,
     * chaque nom renvoie à la fiche publique du nageur (ranking du club) quand elle existe.
     */
    public function performances(Request $request, \App\Services\PerformanceSeasonAnalysis $analysis): View
    {
        return $this->page($request, 'performances', function ($s) use ($request, $analysis) {
            $request->query->set('saison', $s);
            $data = \App\Http\Controllers\Coach\PerformanceAnalysisController::data($request, $analysis);
            unset($data['seasons'], $data['season']);

            return $data + ['profiles' => $analysis->publicProfiles($data['swimmers'])];
        });
    }

    public function swimmers(Request $request): View
    {
        return $this->page($request, 'swimmers', fn ($s) => ['data' => $this->report->swimmers($s)]);
    }

    /** Bilan d'une compétition en PDF (trésorier). */
    public function swimmersPdf(\App\Models\Competition $competition, \App\Services\CompetitionFees $fees)
    {
        \App\Services\CompetitionFees::load(new \Illuminate\Database\Eloquent\Collection([$competition]));

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('committee.competition-pdf', ['r' => $fees->report($competition)])
            ->setPaper('a4')
            ->download('bilan-' . $competition->slug . '.pdf');
    }

    /** Bilans de la saison en CSV (une ligne par compétition). */
    public function swimmersCsv(Request $request)
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        $data = $this->report->swimmers($season);
        $e = fn ($c) => $c === null ? '' : number_format($c / 100, 2, ',', '');

        $rows = [['Date', 'Compétition', 'Ville', 'Catégorie', 'Réunions', 'Nageurs présents', 'Épreuves', 'Tarif épreuve',
            'Frais nageurs', 'Équipes relais', 'Tarif relais', 'Frais relais', 'Total', 'Facturé', 'Payé le', 'Officiels', 'Parents accompagnateurs']];
        foreach ($data['reports'] as $r) {
            $c = $r['competition'];
            $rows[] = [$c->starts_on->format('d/m/Y'), $c->title, $c->city, $c->category_label, $r['sessions'], $r['swimmers']->count(), $r['entries'],
                $e($r['fee']), $e($r['swimmersTotal']), $r['teams'], $e($r['relayFee']), $e($r['relaysTotal']), $e($r['total']),
                $e($r['invoiced']), $r['paidOn']?->format('d/m/Y') ?? '', $r['officials']->implode(', '), $r['parents']->implode(', ')];
        }

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bilans-competitions-' . $season . '.csv"',
        ]);
    }

    public function attendance(Request $request): View
    {
        return $this->page($request, 'attendance', fn ($s) => ['data' => $this->report->attendance($s)]);
    }

    public function club(Request $request): View
    {
        return $this->page($request, 'club', fn ($s) => ['data' => $this->report->club($s)]);
    }

    private function page(Request $request, string $page, callable $data): View
    {
        $seasons = $this->report->seasons();
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
        if (! $seasons->contains($season)) {
            $seasons = $seasons->push($season)->sortDesc()->values();
        }

        CommitteeView::create(['user_id' => $request->user()->id, 'page' => $page, 'season' => $season]);

        return view('committee.' . $page, [
            'season' => $season,
            'seasons' => $seasons,
            'page' => $page,
            'pageInfo' => self::PAGES[$page],
            'membership' => $request->user()->committeeMembership,
        ] + $data($season));
    }
}
