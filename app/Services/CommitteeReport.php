<?php

namespace App\Services;

use App\Http\Controllers\Admin\Members\MemberStatsController;
use App\Models\ClubRanking;
use App\Models\Competition;
use App\Models\CompetitionAttendance;
use App\Models\Conversation;
use App\Models\DownloadLog;
use App\Models\Downloadable;
use App\Models\FfnLicense;
use App\Models\Fiche;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MessageAnnouncement;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PhotoGallery;
use App\Models\PlanningGroup;
use App\Models\PlanningSlot;
use App\Models\PlanningSwimmer;
use App\Models\Post;
use App\Models\PresenceRecord;
use App\Models\ShopProduct;
use App\Models\SwimPerformance;
use App\Models\SwimRecord;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\Video;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Bilans de l'espace comité directeur, par saison (1er septembre → 31 août).
 *
 * Règle : des nombres, des pourcentages et des listes de compétitions. Seule exception (demande du club, 30/11/2026) :
 * les nageurs de chaque compétition (présents, absents, sans réponse) sous la forme « Prénom N. ».
 * Aucune adresse, téléphone ni e-mail d'adhérent ; aucune donnée financière (choix du club).
 */
class CommitteeReport
{
    /** « 2026-2027 » → [1er sept. 2026, 31 août 2027] */
    public static function range(string $season): array
    {
        $start = (int) substr($season, 0, 4);

        return [Carbon::create($start, 9, 1)->startOfDay(), Carbon::create($start + 1, 8, 31)->endOfDay()];
    }

    public static function previous(string $season): string
    {
        $start = (int) substr($season, 0, 4);

        return ($start - 1) . '-' . $start;
    }

    public static function isValid(?string $season): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{4})$/', (string) $season, $m) && (int) $m[2] === (int) $m[1] + 1;
    }

    /** Saisons proposées : celles qui ont des adhésions ou des compétitions, plus la saison en cours. */
    public function seasons(): Collection
    {
        return Membership::query()->distinct()->pluck('season')
            ->merge(Competition::query()->distinct()->pluck('season'))
            ->push(Membership::currentSeason())
            ->filter(fn ($s) => self::isValid($s))
            ->unique()->sortDesc()->values();
    }

    // ------------------------------------------------------------------
    // Tableau de bord
    // ------------------------------------------------------------------

    public function overview(string $season): array
    {
        $prev = self::previous($season);

        return [
            'members' => [$this->activeMemberships($season)->count(), $this->activeMemberships($prev)->count()],
            'licenses' => [$this->licenses($season)->count(), $this->licenses($prev)->count()],
            'competitions' => [Competition::where('season', $season)->count(), Competition::where('season', $prev)->count()],
            'attendance' => [$this->attendanceRate($season), $this->attendanceRate($prev)],
            'accounts' => $this->membersWithAccount($season),
            'appAccounts' => ['total' => User::count(), 'created' => User::whereBetween('created_at', self::range($season))->count()],
            'swimmers' => PlanningSwimmer::active()->count(),
            'groups' => PlanningGroup::active()->count(),
            'content' => $this->contentCounts(),
        ];
    }

    // ------------------------------------------------------------------
    // Adhérents et licences
    // ------------------------------------------------------------------

    public function members(string $season): array
    {
        $all = Membership::with(['member', 'category'])->where('season', $season)->get();
        $actives = $all->where('status', '!=', 'abandon');
        $tranche = fn ($m) => MemberStatsController::ageBracket($m->member?->ageAt($season));

        $byCity = $actives->countBy(fn ($m) => mb_strtoupper(trim((string) $m->member?->city)) ?: 'NON RENSEIGNÉE')->sortDesc();
        $local = $byCity->filter(fn ($n, $city) => str_contains($city, 'BRESSUIRE'))->sum();

        $licenses = $this->licenses($season)->get(['license_type', 'gender', 'license_status']);

        return [
            'total' => $actives->count(),
            'abandons' => $all->count() - $actives->count(),
            'byStatus' => collect(Membership::STATUSES)->map(fn ($s, $k) => ['label' => $s[0], 'count' => $all->where('status', $k)->count()])
                ->filter(fn ($s) => $s['count'] > 0),
            'byCategory' => $actives->groupBy(fn ($m) => $m->category?->label ?? 'Sans catégorie')->map->count()->sortDesc(),
            'bySex' => $actives->countBy(fn ($m) => ['F' => 'Féminin', 'M' => 'Masculin'][$m->member?->gender] ?? 'Non précisé')->sortKeys(),
            'byAge' => collect(MemberStatsController::AGE_BRACKETS)->pluck(0)->push('Âge inconnu')
                ->mapWithKeys(fn ($t) => [$t => $actives->filter(fn ($m) => $tranche($m) === $t)->count()])
                ->filter(fn ($n) => $n > 0),
            'minors' => $actives->filter(fn ($m) => $m->member?->isMinor($season))->count(),
            'bySituation' => $actives->countBy(fn ($m) => Membership::SITUATIONS[$m->situation] ?? 'Non précisée'),
            'cities' => $byCity->take(12),
            'citiesCount' => $byCity->count(),
            'local' => $local,
            'outside' => $actives->count() - $local,
            'fileIncomplete' => $actives->where('file_complete', false)->count(),
            'withAccount' => $this->membersWithAccount($season),
            'licenses' => [
                'total' => $licenses->count(),
                'byType' => $licenses->countBy(fn ($l) => $l->license_type ?: 'Non précisé')->sortDesc(),
                'bySex' => $licenses->countBy(fn ($l) => ['F' => 'Féminin', 'M' => 'Masculin'][$l->gender] ?? 'Non précisé')->sortKeys(),
                'byStatus' => $licenses->countBy(fn ($l) => $l->license_status ?: 'Non précisé'),
                'ffnSeason' => $this->ffnSeason($season),
            ],
            'evolution' => $this->evolution(),
        ];
    }

    /** Adhérents actifs (hors abandons) par saison, et licenciés FFN, pour le graphique d'évolution. */
    private function evolution(): Collection
    {
        $members = Membership::where('status', '!=', 'abandon')->selectRaw('season, count(*) as n')->groupBy('season')->pluck('n', 'season');
        $licenses = FfnLicense::selectRaw('season, count(*) as n')->groupBy('season')->pluck('n', 'season');

        return $members->keys()
            ->merge($licenses->keys()->map(fn ($y) => ($y - 1) . '-' . $y))
            ->filter(fn ($s) => self::isValid($s))->unique()->sort()->values()
            ->mapWithKeys(fn ($s) => [$s => [
                'members' => (int) ($members[$s] ?? 0),
                'licenses' => (int) ($licenses[$this->ffnSeason($s)] ?? 0),
            ]]);
    }

    // ------------------------------------------------------------------
    // Sportif
    // ------------------------------------------------------------------

    public function sport(string $season): array
    {
        [$from, $to] = self::range($season);

        $competitions = Competition::where('season', $season)->orderBy('starts_on')
            ->withCount([
                'attendances as convoques',
                'attendances as presents' => fn ($q) => $q->where('status', 'confirme'),
                'attendances as absents' => fn ($q) => $q->where('status', 'absent'),
                'attendances as forfaits' => fn ($q) => $q->where('status', 'forfait'),
                'attendances as sans_reponse' => fn ($q) => $q->where('status', 'convoque'),
            ])->get();

        $perfs = SwimPerformance::whereBetween('performed_on', [$from->toDateString(), $to->toDateString()]);

        return [
            'competitions' => $competitions,
            'totals' => [
                'convoques' => $competitions->sum('convoques'),
                'presents' => $competitions->sum('presents'),
                'absents' => $competitions->sum('absents'),
                'forfaits' => $competitions->sum('forfaits'),
                'sans_reponse' => $competitions->sum('sans_reponse'),
                'swimmers' => CompetitionAttendance::whereIn('competition_id', $competitions->pluck('id'))->distinct()->count('planning_swimmer_id'),
            ],
            'byLevel' => $competitions->countBy(fn ($c) => $c->level_label),
            'performances' => [
                'times' => (clone $perfs)->where('status', 'valid')->count(),
                'swimmers' => (clone $perfs)->distinct()->count('planning_swimmer_id'),
                'dsq' => (clone $perfs)->where('status', 'dsq')->count(),
            ],
            'clubRecords' => SwimRecord::where('level', 'club')->whereBetween('record_date', [$from->toDateString(), $to->toDateString()])->count(),
            'ranking' => Schema::hasTable('club_rankings')
                ? ClubRanking::visible()->where('season', $to->year)->select('last_name', 'first_name', 'birth_year')->distinct()->get()->count()
                : 0,
        ];
    }

    /** Nageurs convoqués à chaque compétition de la saison (page « Nageurs par compétition », prénom + initiale du nom). */
    /** Nageurs par compétition, avec le bilan de chacune (frais, relais, réunions, officiels, parents, notes). */
    public function swimmers(string $season): array
    {
        $competitions = Competition::where('season', $season)->orderBy('starts_on')->get();
        \App\Services\CompetitionFees::load($competitions);
        $fees = app(\App\Services\CompetitionFees::class);
        $reports = $competitions->mapWithKeys(fn ($c) => [$c->id => $fees->report($c)]);

        return [
            'competitions' => $competitions,
            'reports' => $reports,
            'summary' => $fees->summary($reports->values()),
            'topCost' => self::topCost($reports),
        ];
    }

    /**
     * Les nageurs qui ont coûté le plus en engagements individuels sur la saison
     * (les relais sont facturés par équipe et ne sont pas répartis entre les nageurs).
     */
    public static function topCost(Collection $reports, int $limit = 10): Collection
    {
        return $reports->flatMap(fn ($r) => $r['swimmers']->map(fn ($s) => $s + ['competition_id' => $r['competition']->id]))
            ->groupBy('id')
            ->map(fn ($rows) => [
                'name' => $rows->first()['name'],
                'competitions' => $rows->pluck('competition_id')->unique()->count(),
                'entries' => $rows->sum('count'),
                'amount' => $rows->sum('amount'),
            ])
            ->filter(fn ($r) => $r['amount'] > 0)
            ->sort(fn ($a, $b) => [$b['amount'], $b['entries'], $a['name']] <=> [$a['amount'], $a['entries'], $b['name']])
            ->take($limit)->values();
    }

    // ------------------------------------------------------------------
    // Assiduité
    // ------------------------------------------------------------------

    public function attendance(string $season): array
    {
        $records = $this->presenceRecords($season)->get();

        $rate = fn (Collection $rows) => $rows->count() ? round($rows->where('status', 'present')->count() / $rows->count() * 100, 1) : null;

        $groups = PlanningGroup::whereIn('id', $records->pluck('planning_group_id')->filter()->unique())->pluck('name', 'id');

        return [
            'sessions' => $records->pluck('presence_session_id')->unique()->count(),
            'records' => $records->count(),
            'rate' => $rate($records),
            'byStatus' => collect(PresenceRecord::STATUSES)->map(fn ($label, $k) => $records->where('status', $k)->count()),
            'byGroup' => $records->groupBy('planning_group_id')
                ->map(fn ($rows, $id) => ['name' => $groups[$id] ?? 'Sans groupe', 'sessions' => $rows->pluck('presence_session_id')->unique()->count(), 'rate' => $rate($rows)])
                ->sortBy('name')->values(),
            'byMonth' => $records->groupBy(fn ($r) => substr((string) $r->date, 0, 7))->sortKeys()
                ->map(fn ($rows, $month) => ['label' => ucfirst(Carbon::parse($month . '-01')->locale('fr')->translatedFormat('F Y')), 'rate' => $rate($rows), 'sessions' => $rows->pluck('presence_session_id')->unique()->count()]),
            'slots' => PlanningSlot::where('is_active', true)->count(),
            'groups' => PlanningGroup::active()->withCount('swimmers')->ordered()->get(['id', 'name']),
        ];
    }

    private function attendanceRate(string $season): ?float
    {
        $records = $this->presenceRecords($season);
        $total = (clone $records)->count();

        return $total ? round((clone $records)->where('presence_records.status', 'present')->count() / $total * 100, 1) : null;
    }

    private function presenceRecords(string $season)
    {
        [$from, $to] = self::range($season);

        return PresenceRecord::query()
            ->join('presence_sessions', 'presence_sessions.id', '=', 'presence_records.presence_session_id')
            ->whereBetween('presence_sessions.date', [$from->toDateString(), $to->toDateString()])
            ->select('presence_records.status', 'presence_records.presence_session_id', 'presence_sessions.planning_group_id', 'presence_sessions.date');
    }

    // ------------------------------------------------------------------
    // Vie du club et communication
    // ------------------------------------------------------------------

    public function club(string $season): array
    {
        [$from, $to] = self::range($season);
        $between = fn ($q, $col = 'created_at') => $q->whereBetween($col, [$from, $to]);

        return [
            'accounts' => [
                'total' => User::count(),
                'created' => $between(User::query())->count(),
                'byRole' => User::query()->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                    ->selectRaw('coalesce(roles.name, ?) as role, count(*) as n', ['Sans rôle'])->groupBy('roles.name')->orderByDesc('n')->pluck('n', 'role'),
                'membersWithAccount' => $this->membersWithAccount($season),
            ],
            'content' => $this->contentCounts(),
            'published' => [
                'Articles' => $between(Post::query(), 'published_at')->where('status', 'published')->count(),
                'Pages' => $between(Page::query(), 'published_at')->where('is_published', true)->count(),
                'Fiches pratiques' => $between(Fiche::query(), 'published_at')->where('is_published', true)->count(),
                'Vidéos' => $between(Video::query(), 'published_at')->where('is_published', true)->count(),
                'Galeries photo' => $between(PhotoGallery::query(), 'published_at')->where('is_published', true)->count(),
                'Documents' => $between(Downloadable::query())->count(),
            ],
            'downloads' => $between(DownloadLog::query())->count(),
            'messages' => [
                'announcements' => $between(MessageAnnouncement::query())->count(),
                'recipients' => (int) $between(MessageAnnouncement::query())->sum('recipients_count'),
                'conversations' => $between(Conversation::query())->count(),
            ],
            'partners' => Partner::where('is_active', true)->get(['level'])
                ->countBy(fn ($p) => Partner::LEVELS[$p->level]['label'] ?? $p->level)->sortDesc(),
        ];
    }

    /** Contenus en ligne sur le site (totaux, toutes saisons). */
    public function contentCounts(): array
    {
        return [
            'Articles' => Post::published()->count(),
            'Pages' => Page::where('is_published', true)->count(),
            'Fiches pratiques' => Fiche::where('is_published', true)->count(),
            'Vidéos' => Video::where('is_published', true)->count(),
            'Galeries photo' => PhotoGallery::where('is_published', true)->count(),
            'Documents' => Downloadable::count(),
            'Compétitions publiées' => Competition::published()->count(),
            'Partenaires' => Partner::where('is_active', true)->count(),
            'Produits boutique' => ShopProduct::where('is_active', true)->count(),
            "Membres de l'équipe" => TeamMember::where('is_active', true)->count(),
        ];
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    private function activeMemberships(string $season)
    {
        return Membership::where('season', $season)->where('status', '!=', 'abandon');
    }

    /** Saison FFN (année de fin) : 2026-2027 → 2027. */
    private function ffnSeason(string $season): int
    {
        return (int) substr($season, 5, 4);
    }

    private function licenses(string $season)
    {
        return FfnLicense::where('season', $this->ffnSeason($season));
    }

    /** Adhérents actifs de la saison dont au moins un compte du site est rattaché (à lui ou à sa fiche nageur). */
    private function membersWithAccount(string $season): array
    {
        $ids = $this->activeMemberships($season)->pluck('member_id')->unique();
        $with = Member::whereIn('id', $ids)
            ->where(fn ($q) => $q->whereHas('users')->orWhereHas('swimmer.users'))
            ->count();

        return ['with' => $with, 'total' => $ids->count(), 'rate' => $ids->count() ? round($with / $ids->count() * 100) : null];
    }
}
