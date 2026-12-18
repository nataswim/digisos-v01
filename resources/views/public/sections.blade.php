@extends('layouts.public')

@section('title', 'Toutes les rubriques')
@section('meta_description', 'Toutes les rubriques du site du CNBB classées par thème : le club, nager au CNBB, la compétition, la vie du club, soutenir le club, votre compte et l\'application.')

@section('content')
@php
    // Une carte par thème. Chaque lien : [libellé, route, explication]. Un lien dont la route n'existe pas n'est pas affiché.
    $compte = auth()->check()
        ? [['Mon espace', null, 'Votre tableau de bord : séances, convocations, messages du club.', get_dashboard_route()],
           ['Mes notifications', 'notifications.inbox', 'Les messages envoyés par le club sur l\'application.']]
        : [['Connexion', 'login', 'Accéder à votre espace adhérent, parent ou coach.'],
           ['Créer un compte', 'register', 'Ouvrir un compte pour suivre les nouvelles du club.']];

    $rubriques = [
        ['le-club', 'Le club', 'fa-water', '#24679a', 'Qui sommes-nous, où nager, qui contacter.', [
            ['Présentation et historique', 'about', 'Le CNBB depuis 1954 : histoire, valeurs et projet du club.'],
            ['Informations du club', 'public.pages.index', 'Règlement, organisation et documents d\'information.'],
            ['L\'équipe du club', 'team.index', 'Les bénévoles, le bureau et l\'encadrement.'],
            ['Où nager', 'swimspot.index', 'Les piscines et lieux de baignade de la région, avec photos et infos pratiques.'],
            ['Revue de presse', 'press', 'Le club dans les journaux.'],
            ['Contact', 'contact', 'Écrire au club ou trouver ses coordonnées.'],
        ]],
        ['nager', 'Nager au CNBB', 'fa-person-swimming', '#157a5a', 'Les groupes, les horaires et l\'inscription.', [
            ['Groupes et horaires', 'schedule', 'Les créneaux d\'entraînement de chaque groupe.'],
            ['Le parcours du nageur', 'parcours', 'De l\'école de natation à la compétition, étape par étape.'],
            ['Inscription et tarifs', 'pricing', 'Tarifs, pièces à fournir et dossier d\'inscription.'],
        ]],
        ['competition', 'Compétition', 'fa-trophy', '#b84d0e', 'Calendrier, temps de référence et résultats du club.', [
            ['Calendrier des compétitions', 'competitions.index', 'Les compétitions de la saison, programme et infos pratiques.'],
            ['Grilles de qualification', 'qualifications.index', 'Les temps à réaliser pour chaque championnat.'],
            ['Records', 'records.index', 'Les records du club par nage, distance et catégorie.'],
            ['Ranking du club', 'club-rankings.index', 'Le classement des nageurs du club par saison.'],
            ['Statistiques du ranking', 'club-rankings.stats', 'Les chiffres clés du classement.'],
            ['Liens utiles', 'links.index', 'FFN, extraNat, comités et sites de référence.'],
        ]],
        ['vie-du-club', 'Vie du club', 'fa-newspaper', '#2f80b8', 'Actualités, photos, vidéos et documents.', [
            ['Actualités', 'posts.public.index', 'Les dernières nouvelles du club.'],
            ['Infos pratiques', 'public.fiches.index', 'Les réponses aux questions fréquentes.'],
            ['Au fil de l\'eau', 'public.videos.index', 'Les vidéos du club.'],
            ['Galeries photo', 'galleries.index', 'Les photos des compétitions et des événements.'],
            ['Ressources à télécharger', 'ebook.index', 'Documents, guides et formulaires.'],
        ]],
        ['soutenir', 'Soutenir le club', 'fa-handshake', '#7d3c98', 'Partenaires, mécénat, dons et boutique.', [
            ['Nos partenaires', 'partners.index', 'Les entreprises et collectivités qui soutiennent le club.'],
            ['Devenir mécène', 'support.mecenat', 'Soutenir le club et bénéficier d\'une réduction d\'impôt.'],
            ['Faire un don', 'support.donation', 'Aider le club, même avec un petit montant.'],
            ['Boutique', 'shop.index', 'Bonnets, textiles et articles aux couleurs du club.'],
        ]],
        ['compte', 'Mon compte et l\'application', 'fa-mobile-screen', '#1c2111', 'Votre espace, l\'application et l\'aide du site.', array_merge($compte, [
            ['Application CNBB', 'app.install', 'Installer l\'application sur votre téléphone et activer les notifications.'],
            ['Guide d\'utilisation', 'guide', 'Comment utiliser le site et votre espace.'],
            ['Rechercher', 'search', 'Chercher un article, une page ou un document.'],
        ])],
    ];

    // Ne garder que les liens dont la page existe
    $rubriques = collect($rubriques)->map(function ($r) {
        $r[5] = collect($r[5])->map(function ($l) {
            $url = $l[3] ?? (Route::has($l[1]) ? route($l[1]) : null);

            return $url ? ['label' => $l[0], 'url' => $url, 'text' => $l[2]] : null;
        })->filter()->values();

        return $r;
    })->filter(fn ($r) => $r[5]->isNotEmpty())->values();
@endphp

<x-public.hero
    title="Toutes les rubriques"
    eyebrow="Plan du site"
    icon="fa-compass"
    lead="Trouvez une information du site par thème : le club, les créneaux, la compétition, la vie du club, les partenaires et votre compte.">
</x-public.hero>

<section class="py-5 bg-light">
    <div class="container-lg">
        {{-- Recherche dans les rubriques et accès direct à un thème --}}
        <div class="sr-tools mb-4">
            <label for="sr-filter" class="form-label fw-bold mb-1">Que cherchez-vous ?</label>
            <div class="sr-search">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="sr-filter" class="form-control form-control-lg" placeholder="Ex. : horaires, records, inscription…" autocomplete="off" aria-describedby="sr-count">
            </div>
            <p id="sr-count" class="small text-muted mt-2 mb-3" aria-live="polite"></p>
            <nav aria-label="Thèmes" class="sr-pills">
                @foreach ($rubriques as [$id, $titre, $icone, $couleur])
                    <a href="#{{ $id }}" style="--sr-color: {{ $couleur }};"><i class="fas {{ $icone }} me-1" aria-hidden="true"></i>{{ $titre }}</a>
                @endforeach
            </nav>
        </div>

        <div class="row g-4" id="sr-grid">
            @foreach ($rubriques as [$id, $titre, $icone, $couleur, $description, $liens])
                <div class="col-md-6 col-xl-4 sr-col">
                    <section class="sr-card h-100" id="{{ $id }}" style="--sr-color: {{ $couleur }};" aria-labelledby="{{ $id }}-titre">
                        <header class="sr-card__head">
                            <span class="sr-card__icon"><i class="fas {{ $icone }}" aria-hidden="true"></i></span>
                            <div>
                                <h2 id="{{ $id }}-titre">{{ $titre }}</h2>
                                <p>{{ $description }}</p>
                            </div>
                        </header>
                        <ul class="sr-links">
                            @foreach ($liens as $lien)
                                <li data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($titre . ' ' . $lien['label'] . ' ' . $lien['text'])) }}">
                                    <a href="{{ $lien['url'] }}">
                                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                                        <span><strong>{{ $lien['label'] }}</strong><small>{{ $lien['text'] }}</small></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            @endforeach
        </div>

        <p id="sr-empty" class="text-center text-muted py-4" hidden>
            Aucune rubrique ne correspond. Essayez un autre mot, ou utilisez la <a href="{{ route('search') }}">recherche du site</a>.
        </p>
    </div>
</section>
@endsection

@push('styles')
<style>
    .sr-tools { background: #fff; border-radius: 1rem; padding: 1.25rem 1.4rem; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 6%); }
    .sr-search { position: relative; max-width: 36rem; }
    .sr-search > i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #6c757d; }
    .sr-search input { padding-left: 2.6rem; border-radius: .75rem; }
    .sr-pills { display: flex; flex-wrap: wrap; gap: .5rem; }
    .sr-pills a { display: inline-flex; align-items: center; padding: .4rem .85rem; border-radius: 2rem; background: #f0f1f0; color: #1c2111; font-weight: 600; font-size: .9rem; text-decoration: none; border: 2px solid transparent; transition: background-color .15s, color .15s; }
    .sr-pills a i { color: var(--sr-color); }
    .sr-pills a:hover, .sr-pills a:focus-visible { background: #000; color: #fff; border-color: #efa525; }
    .sr-pills a:hover i, .sr-pills a:focus-visible i { color: #efa525; }
    .sr-card { background: #fff; border-radius: 1rem; overflow: hidden; box-shadow: 0 .5rem 1.5rem rgb(0 0 0 / 7%); border-top: 6px solid var(--sr-color); scroll-margin-top: 1rem; display: flex; flex-direction: column; }
    .sr-card__head { display: flex; gap: .9rem; align-items: flex-start; padding: 1.2rem 1.3rem .8rem; }
    .sr-card__icon { flex: none; width: 3rem; height: 3rem; border-radius: .8rem; display: inline-flex; align-items: center; justify-content: center; background: var(--sr-color); color: #fff; font-size: 1.25rem; }
    .sr-card h2 { font-size: 1.2rem; font-weight: 800; margin: 0 0 .2rem; color: #1c2111; }
    .sr-card__head p { margin: 0; color: #5f6b73; font-size: .92rem; }
    .sr-links { list-style: none; margin: 0; padding: 0 .6rem .8rem; }
    .sr-links a { display: flex; gap: .7rem; align-items: flex-start; padding: .6rem .7rem; border-radius: .6rem; color: #1c2111; text-decoration: none; border-left: 4px solid transparent; transition: background-color .15s, color .15s; }
    .sr-links a > i { color: #efa525; margin-top: .3rem; font-size: .8rem; transition: transform .15s; }
    .sr-links strong { display: block; font-weight: 700; }
    .sr-links small { display: block; color: #5f6b73; font-size: .85rem; line-height: 1.35; }
    .sr-links a:hover, .sr-links a:focus-visible { background: #000; color: #fff; border-left-color: #efa525; }
    .sr-links a:hover small, .sr-links a:focus-visible small { color: #d0d0d0; }
    .sr-links a:hover > i, .sr-links a:focus-visible > i { transform: translateX(3px); }
    @media (prefers-reduced-motion: reduce) { .sr-links a > i, .sr-links a, .sr-pills a { transition: none; } }
</style>
@endpush

@push('scripts')
<script>
// Filtre des rubriques : masque les liens qui ne contiennent pas le texte saisi (sans accents ni majuscules)
(() => {
    const input = document.getElementById('sr-filter');
    if (!input) return;
    const items = [...document.querySelectorAll('.sr-links li')];
    const cols = [...document.querySelectorAll('.sr-col')];
    const count = document.getElementById('sr-count'), empty = document.getElementById('sr-empty');
    const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    const apply = () => {
        const q = norm(input.value);
        let shown = 0;
        items.forEach((li) => { const ok = !q || li.dataset.search.includes(q); li.hidden = !ok; if (ok) shown++; });
        cols.forEach((c) => { c.hidden = !c.querySelector('.sr-links li:not([hidden])'); });
        empty.hidden = shown > 0;
        count.textContent = q ? shown + (shown > 1 ? ' pages trouvées' : ' page trouvée') : items.length + ' pages classées en ' + cols.length + ' thèmes';
    };
    input.addEventListener('input', apply);
    apply();
})();
</script>
@endpush
