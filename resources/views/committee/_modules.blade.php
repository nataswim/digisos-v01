{{-- Liens vers les modules du site public (nouvel onglet). --}}
@php
    $modules = [
        ['Accueil du site', 'fa-house', 'home'],
        ['Actualités', 'fa-newspaper', 'posts.public.index'],
        ['Infos pratiques', 'fa-info-circle', 'public.fiches.index'],
        ['Informations du club', 'fa-file-alt', 'public.pages.index'],
        ['Ressources (documents)', 'fa-download', 'ebook.index'],
        ['Vidéos', 'fa-play-circle', 'public.videos.index'],
        ['Galeries photo', 'fa-images', 'galleries.index'],
        ['Calendrier des compétitions', 'fa-trophy', 'competitions.index'],
        ['Grilles de qualification', 'fa-stopwatch', 'qualifications.index'],
        ['Records', 'fa-medal', 'records.index'],
        ['Ranking du club', 'fa-ranking-star', 'club-rankings.index'],
        ['Groupes et horaires', 'fa-calendar-week', 'schedule'],
        ['Le parcours du nageur', 'fa-route', 'parcours'],
        ['Nous rejoindre', 'fa-user-plus', 'pricing'],
        ["L'équipe du club", 'fa-users', 'team.index'],
        ['Partenaires', 'fa-handshake', 'partners.index'],
        ['Boutique', 'fa-shopping-bag', 'shop.index'],
        ['Outils & calculateurs', 'fa-calculator', 'tools.index'],
        ['Contact', 'fa-envelope', 'contact'],
    ];
@endphp
<div class="row g-2">
    @foreach ($modules as [$label, $icon, $route])
        @if (Route::has($route))
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <a href="{{ route($route) }}" class="cd-module" target="_blank" rel="noopener">
                    <i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted" aria-hidden="true"></i><span class="visually-hidden"> (nouvel onglet)</span>
                </a>
            </div>
        @endif
    @endforeach
</div>
