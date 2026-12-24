{{--
    Menu principal du site public.
    Styles : resources/scss/layout/_public.scss (.public-navbar) et themes/_custom.scss (.navurl)

    Pour modifier le menu, il suffit de changer le tableau $menu ci-dessous :
      - une entrée avec « route » est un lien simple ;
      - une entrée avec « children » est un sous-menu déroulant ;
      - dans un sous-menu, ['divider' => true] ajoute un trait de séparation.
    « active » indique les routes pour lesquelles l'entrée est surlignée.
--}}
@php
    // Rubriques en majuscules avec la vague ; survol noir pour toutes. Sous-menus : une flèche identique pour tous les liens.
    $menu = [
        [
            'label'    => 'Vie du club',
            'id'       => 'vieDuClubDropdown',
            'children' => [
                ['label' => 'Actualités',       'icon' => 'fa-newspaper',   'route' => 'posts.public.index',  'active' => ['posts.public.*']],
                ['label' => 'Infos pratiques',  'icon' => 'fa-info-circle', 'route' => 'public.fiches.index', 'active' => ['public.fiches.*']],
                ['label' => 'Ressources',       'icon' => 'fa-download',    'route' => 'ebook.index',         'active' => ['ebook.*']],
                ['divider' => true],
                ['label' => 'Au fil de l\'eau', 'icon' => 'fa-play-circle', 'route' => 'public.videos.index', 'active' => ['public.videos.*']],
                ['label' => 'Galeries photo',   'icon' => 'fa-images',      'route' => 'galleries.index',     'active' => ['galleries.*']],
                ['label' => 'Revue de presse',  'icon' => 'fa-newspaper',   'route' => 'press',               'active' => ['press']],
                ['divider' => true],
                ['label' => 'Présentation et historique', 'icon' => 'fa-water',         'route' => 'about',                      'active' => ['about']],
                ['label' => 'Informations du club',       'icon' => 'fa-file-alt',      'route' => 'public.pages.index',         'active' => ['public.pages.*']],
                ['label' => 'L\'équipe du club',          'icon' => 'fa-users',         'route' => 'team.index',                 'active' => ['team.*']],
                ['label' => 'Où nager',                   'icon' => 'fa-swimming-pool', 'route' => 'swimspot.index', 'active' => ['swimspot.*']],
                ['label' => 'Contact',                    'icon' => 'fa-envelope',      'route' => 'contact',                    'active' => ['contact']],
                ['divider' => true],
                ['label' => 'Application CNBB',           'icon' => 'fa-mobile-screen', 'route' => 'app.install',                'active' => ['app.install']],
            ],
        ],

        [
            'label'    => 'Compétition',
            'id'       => 'competitionDropdown',
            'children' => [
                ['label' => 'Calendrier des compétitions', 'icon' => 'fa-trophy',      'route' => 'competitions.index',   'active' => ['competitions.*']],
                ['label' => 'Grilles de qualification',    'icon' => 'fa-stopwatch',   'route' => 'qualifications.index', 'active' => ['qualifications.*']],
                ['label' => 'Records',                     'icon' => 'fa-medal',       'route' => 'records.index',        'active' => ['records.index']],
                ['label' => 'Records battus cette saison', 'icon' => 'fa-bolt',        'route' => 'records.beaten',       'active' => ['records.beaten']],
                ['label' => 'Ranking du club',             'icon' => 'fa-ranking-star', 'route' => 'club-rankings.index', 'active' => ['club-rankings.*']],
                ['label' => 'Liens utiles',                'icon' => 'fa-link',        'route' => 'links.index',          'active' => ['links.*']],
                ['divider' => true],
                ['label' => 'Outils & calculateurs',       'icon' => 'fa-calculator',  'route' => 'tools.index',          'active' => ['tools.*']],
            ],
        ],

        [
            'label'    => 'Créneaux',
            'id'       => 'creneauxDropdown',
            'children' => [
                ['label' => 'Groupes et horaires', 'icon' => 'fa-calendar-alt', 'route' => 'schedule', 'active' => ['schedule']],
                ['label' => 'Le parcours du nageur', 'icon' => 'fa-route', 'route' => 'parcours', 'active' => ['parcours']],
                ['label' => 'Le rôle des parents', 'icon' => 'fa-people-roof', 'route' => 'parcours.parents', 'active' => ['parcours.parents']],
                ['label' => 'S\'inscrire au club', 'icon' => 'fa-user-plus',    'route' => 'pricing',  'active' => ['pricing']],
            ],
        ],

        [
            'label'    => 'Partenaires',
            'id'       => 'partenairesDropdown',
            'children' => [
                ['label' => 'Nos partenaires', 'icon' => 'fa-handshake',          'route' => 'partners.index',   'active' => ['partners.*']],
                ['label' => 'Devenir mécène',  'icon' => 'fa-hand-holding-heart', 'route' => 'support.mecenat',  'active' => ['support.mecenat']],
                ['label' => 'Faire un don',    'icon' => 'fa-heart',              'route' => 'support.donation', 'active' => ['support.donation']],
            ],
        ],
        ['label' => 'Inscription',    'route' => 'pricing',    'active' => ['pricing']],
        ['label' => 'Boutique',       'route' => 'shop.index', 'active' => ['shop.*']],
    ];
@endphp

<style>
    /* Premier niveau : majuscules, vague orange ; survol et sous-menu ouvert : fond noir, texte blanc */
    .public-navbar .nav-item > .navurl { text-transform: uppercase; letter-spacing: .04em; font-size: .9rem; transition: background-color .15s, color .15s; }
    .public-navbar .nav-item > .navurl:hover,
    .public-navbar .nav-item > .navurl:focus-visible,
    .public-navbar .nav-item > .navurl.show {
        background-image: none !important;
        background-color: #000 !important;
        border-bottom-color: #efa525;
        color: #fff !important;
    }
    .public-navbar .nav-item > .navurl.active { border-bottom-color: #1c2111; font-weight: 700; }
    .public-navbar .nav-item > .navurl:hover .fa-water,
    .public-navbar .nav-item > .navurl.show .fa-water { color: #efa525; }
    @media (min-width: 1200px) and (max-width: 1399.98px) { .public-navbar .nav-item > .navurl { font-size: .82rem; letter-spacing: .02em; } }

    /* Sous-menus : même flèche pour tous ; survol noir avec un trait orange à gauche */
    .public-navbar .nav-item .dropdown-item { border-left: 4px solid transparent; transition: background-color .15s, color .15s; }
    .public-navbar .nav-item .dropdown-item .pm-arrow { color: #efa525; width: 1rem; transition: transform .15s; }
    .public-navbar .nav-item .dropdown-item:hover,
    .public-navbar .nav-item .dropdown-item:focus-visible {
        background-color: #000;
        border-left-color: #efa525;
        color: #fff;
    }
    .public-navbar .nav-item .dropdown-item:hover .pm-arrow,
    .public-navbar .nav-item .dropdown-item:focus-visible .pm-arrow { transform: translateX(3px); }
    .public-navbar .nav-item .dropdown-item.active .pm-arrow { color: #fff; }
    @media (prefers-reduced-motion: reduce) { .public-navbar .nav-item .dropdown-item .pm-arrow { transition: none; } }

    /* Téléphone : boutons Connexion / Inscription à côté du menu (classes propres : le site met les .d-flex en colonne sur téléphone) */
    .pm-mobile-account { display: flex; flex-direction: row; align-items: center; gap: .4rem; margin-left: auto; margin-right: .5rem; }
    .pm-round { flex: none; }
    .pm-round { display: inline-flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; min-width: 54px; height: 48px; padding: 0 .4rem; border-radius: 12px; text-decoration: none; font-size: 1.05rem; box-shadow: 0 2px 6px rgb(0 0 0 / 12%); }
    .pm-round span { font-size: .62rem; font-weight: 700; line-height: 1; }
    .pm-round--login { background: #000; color: #fff; }
    .pm-round--login:hover, .pm-round--login:focus-visible { background: #2f80b8; color: #fff; }
    .pm-round--register { background: #efa525; color: #1c2111; }
    .pm-round--register:hover, .pm-round--register:focus-visible { background: #d98e10; color: #1c2111; }
    .pm-round--user { min-width: 46px; width: 46px; height: 46px; border-radius: 50%; background: #2f80b8; color: #fff; font-weight: 700; }
    .pm-round--user:hover, .pm-round--user:focus-visible { background: #24679a; color: #fff; }
    @media (max-width: 419.98px) {
        .public-navbar .navbar-brand { margin-right: .25rem; }
        .public-navbar .navbar-brand img { height: 50px !important; max-width: 128px !important; }
        .pm-round { min-width: 50px; height: 44px; padding: 0 .3rem; }
        .pm-round span { font-size: .58rem; }
        .pm-mobile-account { gap: .3rem; margin-right: .35rem; }
        .public-navbar .navbar-toggler { padding: .3rem .45rem; }
        .pm-round--user { min-width: 44px; width: 44px; height: 44px; }
    }
    @media (max-width: 359.98px) {
        .public-navbar .container-lg { padding-left: .5rem; padding-right: .5rem; }
        .public-navbar .navbar-brand img { max-width: 100px !important; height: 44px !important; padding: 3px !important; }
        .pm-round { min-width: 46px; height: 42px; }
        .public-navbar .navbar-toggler { padding: .25rem .35rem; }
        .public-navbar .navbar-toggler-icon { width: 1.3em; height: 1.3em; }
    }
</style>

<nav class="navbar navbar-expand-xl public-navbar" aria-label="Menu principal">
    <div class="container-lg">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/logo/logo_cnbb_natation.png') }}"
                 alt="CNBB — accueil du site"
                 class="img-fluid" style=" background: #f0f1f0; padding: 5px; border-radius: 20px; ">
        </a>

        {{-- Téléphone et tablette : accès au compte à côté du menu ☰ --}}
        <div class="pm-mobile-account d-xl-none">
            @auth
                <a href="{{ get_dashboard_route() }}" class="pm-round pm-round--user" aria-label="Mon espace" title="Mon espace">
                    {{ mb_strtoupper(mb_substr(auth()->user()->first_name ?: auth()->user()->name, 0, 1)) }}
                </a>
            @else
                <a href="{{ route('login') }}" class="pm-round pm-round--login" title="Connexion">
                    <i class="fas fa-right-to-bracket" aria-hidden="true"></i><span>Connexion</span>
                </a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="pm-round pm-round--register" title="Créer un compte">
                        <i class="fas fa-user-plus" aria-hidden="true"></i><span>Inscription</span>
                    </a>
                @endif
            @endauth
        </div>

        <!-- Bouton du menu sur mobile -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Rubriques -->
            <ul class="navbar-nav me-auto ms-xl-4">
                @foreach ($menu as $item)
                    @if (isset($item['children']))
                        @php
                            // Le sous-menu est surligné quand l'une de ses pages est affichée
                            $groupActive = collect($item['children'])
                                ->filter(fn ($child) => isset($child['active']))
                                ->contains(fn ($child) => request()->routeIs(...$child['active']));
                        @endphp
                        <li class="nav-item dropdown">
                            <a class="nav-link navurl dropdown-toggle {{ $groupActive ? 'active' : '' }}"
                               href="#" id="{{ $item['id'] }}" role="button"
                               data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-water me-2" aria-hidden="true"></i>{{ $item['label'] }}
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="{{ $item['id'] }}">
                                @foreach ($item['children'] as $child)
                                    @if (! empty($child['divider']))
                                        <li><hr class="dropdown-divider"></li>
                                    @else
                                        <li>
                                            <a class="dropdown-item {{ request()->routeIs(...$child['active']) ? 'active' : '' }}"
                                               href="{{ route($child['route']) }}"
                                               @if (request()->routeIs(...$child['active'])) aria-current="page" @endif>
                                                <i class="fas fa-chevron-right pm-arrow me-2" aria-hidden="true"></i>{{ $child['label'] }}
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link navurl {{ request()->routeIs(...$item['active']) ? 'active' : '' }}"
                               href="{{ route($item['route']) }}"
                               @if (request()->routeIs(...$item['active'])) aria-current="page" @endif>
                                <i class="fas fa-water me-2" aria-hidden="true"></i>{{ $item['label'] }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>

            <!-- Actions : recherche, compte -->
            <div class="public-navbar-actions d-flex align-items-center gap-2">
                <a href="{{ route('search') }}" class="btn btn-sm btn-light border" title="Rechercher sur le site">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <span class="visually-hidden">Rechercher sur le site</span>
                </a>

                @auth
                    @php
                        try { $messagesNonLus = \App\Models\Conversation::unreadCountFor(auth()->user()); } catch (\Throwable $e) { $messagesNonLus = 0; }
                    @endphp
                    <div class="dropdown">
                        <button class="btn btn-sm btn-warning text-white dropdown-toggle d-flex align-items-center position-relative"
                                type="button" id="userDropdown"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="public-navbar-avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="d-none d-md-inline">{{ auth()->user()->first_name ?: auth()->user()->name }}</span>
                            <span class="visually-hidden">Mon compte</span>
                            @if ($messagesNonLus)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $messagesNonLus }}<span class="visually-hidden"> message(s) non lu(s)</span></span>
                            @endif
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="userDropdown">
                            @if (auth()->user()->hasRole('admin'))
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                        <i class="fas fa-cog text-danger me-2" aria-hidden="true"></i>Administration
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                            @endif
                            <li>
                                <a class="dropdown-item" href="{{ get_dashboard_route() }}">
                                    <i class="fas fa-tachometer-alt text-dark me-2" aria-hidden="true"></i>Mon tableau de bord
                                </a>
                            </li>
                            @if (! auth()->user()->hasRole('visitor'))
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="{{ route('user.messages.index') }}">
                                        <i class="fas fa-envelope text-primary me-2" aria-hidden="true"></i>Mes messages
                                        @if ($messagesNonLus)<span class="badge rounded-pill bg-danger ms-auto">{{ $messagesNonLus }}<span class="visually-hidden"> non lu(s)</span></span>@endif
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('user.competitions.index') }}">
                                        <i class="fas fa-trophy text-warning me-2" aria-hidden="true"></i>Mes compétitions
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <i class="fas fa-user text-info me-2" aria-hidden="true"></i>Mon profil
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Se déconnecter
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-warning text-white">
                        <i class="fas fa-sign-in-alt me-1" aria-hidden="true"></i>Connexion
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>