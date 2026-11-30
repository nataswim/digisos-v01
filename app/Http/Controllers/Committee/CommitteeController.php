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
 * Uniquement des chiffres, sans nom d'adhérent ni donnée financière.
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
        'committee.deadlines.index' => ['Échéancier', 'fa-calendar-day'],
        'committee.ag.index' => ['Assemblée générale', 'fa-users-rectangle'],
        'committee.discussion.index' => ['Discussion', 'fa-comments'],
        'committee.hr.index' => ['Heures des coachs', 'fa-user-clock'],
    ];

    public const PAGES = [
        'dashboard' => ['Tableau de bord', 'fa-gauge-high'],
        'members' => ['Adhérents et licences', 'fa-address-book'],
        'sport' => ['Sportif / compétition', 'fa-trophy'],
        'swimmers' => ['Nageurs par compétition', 'fa-person-swimming'],
        'attendance' => ['Assiduité', 'fa-clipboard-check'],
        'club' => ['Vie du club et site', 'fa-globe'],
    ];

    public function __construct(private CommitteeReport $report) {}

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
        ]]);
    }

    public function members(Request $request): View
    {
        return $this->page($request, 'members', fn ($s) => ['data' => $this->report->members($s)]);
    }

    public function sport(Request $request): View
    {
        return $this->page($request, 'sport', fn ($s) => ['data' => $this->report->sport($s)]);
    }

    public function swimmers(Request $request): View
    {
        return $this->page($request, 'swimmers', fn ($s) => ['data' => $this->report->swimmers($s)]);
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
