<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models;
use App\Services\CommitteeReport;
use App\Support\EspaceMenu;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tableau de bord de l'administration (/admin/dashboard) :
 * 1. chiffres clés de la saison (comme le comité directeur, en plus détaillé) ;
 * 2. dernières connexions d'adhérents, dernières adhésions, derniers comptes créés ;
 * 3. une carte par entrée du menu d'administration, rangées par rubrique (fond de couleur par rubrique).
 *    Les cartes viennent du menu de gauche (EspaceMenu) : un module ajouté au menu apparaît ici tout seul.
 */
class DashboardController extends Controller
{
    /** Nombre d'éléments affiché sur certaines cartes (libellé de l'entrée du menu → modèle, [singulier, pluriel]). */
    private const COUNTS = [
        'Articles' => [Models\Post::class, ['article', 'articles']],
        'Fiches pratiques' => [Models\Fiche::class, ['fiche', 'fiches']],
        'Pages' => [Models\Page::class, ['page', 'pages']],
        'Partenaires' => [Models\Partner::class, ['partenaire', 'partenaires']],
        'Boutique' => [Models\ShopProduct::class, ['produit', 'produits']],
        "L'équipe du club" => [Models\TeamMember::class, ['membre', 'membres']],
        'Liens utiles' => [Models\Link::class, ['lien', 'liens']],
        'Vidéos' => [Models\Video::class, ['vidéo', 'vidéos']],
        'Images' => [Models\Media::class, ['image', 'images']],
        'Galeries et bannières' => [Models\PhotoGallery::class, ['galerie', 'galeries']],
        'Documents' => [Models\Downloadable::class, ['document', 'documents']],
        'Compétitions' => [Models\Competition::class, ['compétition', 'compétitions']],
        'Planning' => [Models\PlanningSlot::class, ['créneau', 'créneaux']],
        'Adhérents' => [Models\Member::class, ['adhérent', 'adhérents']],
        'Licences FFN' => [Models\FfnLicense::class, ['licencié', 'licenciés']],
        'Comptes et accès' => [Models\User::class, ['compte', 'comptes']],
    ];

    /** Rôles regroupés pour le chiffre « comptes sur l'application ». */
    private const ACCOUNT_GROUPS = ['visitor' => 'Visiteurs', 'user' => 'Adhérents'];

    public function __invoke(Request $request, CommitteeReport $report): View
    {
        $seasons = $report->seasons();
        $season = CommitteeReport::isValid($request->query('saison')) && $seasons->contains($request->query('saison'))
            ? $request->query('saison') : Models\Membership::currentSeason();

        return view('admin.dashboard', [
            'season' => $season,
            'seasons' => $seasons,
            'kpi' => $this->kpis($report, $season),
            'recent' => $this->recent(),
            'sections' => $this->sections(),
        ]);
    }

    // ---------------------------------------------------------------- chiffres clés

    private function kpis(CommitteeReport $report, string $season): array
    {
        $o = $report->overview($season);
        $club = $report->club($season);

        $competitions = Models\Competition::where('season', $season);
        $byRole = Models\User::query()->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->selectRaw('roles.slug as slug, count(*) as n')->groupBy('roles.slug')->pluck('n', 'slug');
        $accounts = collect(self::ACCOUNT_GROUPS)->mapWithKeys(fn ($label, $slug) => [$label => (int) ($byRole[$slug] ?? 0)])
            ->put('Autres (coachs, éditeurs, admin)', (int) $byRole->except(array_keys(self::ACCOUNT_GROUPS))->sum());

        return [
            'members' => $o['members'],
            'licenses' => $o['licenses'],
            'competitions' => $o['competitions'],
            'competitionsPast' => (clone $competitions)->whereDate('ends_on', '<', today())->count(),
            'competitionsUpcoming' => (clone $competitions)->whereDate('ends_on', '>=', today())->count(),
            'attendance' => $o['attendance'],
            'accounts' => $o['appAccounts'] + ['byGroup' => $accounts],
            'membersWithAccount' => $o['accounts'],
            'swimmers' => $o['swimmers'],
            'groups' => $o['groups'],
            'published' => $club['published'],
            'online' => $o['content'],
            'messages' => $club['messages'],
            'downloads' => $club['downloads'],
        ];
    }

    // ---------------------------------------------------------------- listes récentes

    private function recent(): array
    {
        $adherentRole = Models\Role::where('slug', 'user')->value('id');

        return [
            'logins' => Models\User::where('role_id', $adherentRole)->whereNotNull('last_login_at')
                ->latest('last_login_at')->limit(6)->get(['id', 'name', 'first_name', 'last_name', 'last_login_at']),
            'memberships' => Models\Membership::with('member:id,first_name,last_name')->latest('created_at')->limit(6)
                ->get(['id', 'member_id', 'season', 'situation', 'created_at']),
            'accounts' => Models\User::with('role:id,name')->latest('created_at')->limit(6)
                ->get(['id', 'name', 'first_name', 'last_name', 'role_id', 'created_at']),
        ];
    }

    // ---------------------------------------------------------------- cartes des rubriques

    private function sections(): array
    {
        $sections = [];
        foreach (EspaceMenu::build('admin') as $i => $group) {
            $cards = [];
            foreach ($group['items'] as $item) {
                if (! isset($item['links']) && ($item['url'] ?? null) === route('admin.dashboard')) {
                    continue; // la page elle-même
                }
                $cards[] = [
                    'label' => $item['label'],
                    'url' => $item['url'] ?? $item['links'][0]['url'],
                    'external' => $item['external'] ?? ($item['links'][0]['external'] ?? false),
                    'links' => isset($item['links']) && count($item['links']) > 1 ? $item['links'] : [],
                    'badge' => $item['badge'] ?? null,
                    'count' => $this->count($item['label']),
                ];
            }
            if ($cards) {
                $sections[] = ['title' => $group['heading'] ?? 'Accès rapide', 'cards' => $cards];
            }
        }

        return $sections;
    }

    private function count(string $label): ?string
    {
        if (! isset(self::COUNTS[$label])) {
            return null;
        }
        [$model, [$one, $many]] = self::COUNTS[$label];

        try {
            $n = $model::count();
        } catch (\Throwable $e) {
            return null;
        }

        return $n . ' ' . ($n > 1 ? $many : $one);
    }
}
