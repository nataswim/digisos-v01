{{--
    Pied de page du site public (même organisation que bidaya2025) :
      1. bandeau d'appel (visiteur : s'inscrire / créer un compte ; connecté : mon espace) ;
      2. présentation du club, coordonnées, application, réseaux sociaux ;
      3. trois colonnes de liens sans icônes (accordéons sur téléphone) ;
      4. barre du bas : copyright, liens légaux (une seule fois), haut de page, crédits.
    Styles dans ce fichier (classes .cf-*), bleu nuit du club, bordure orange.
--}}
@php
    // Réseaux sociaux du club : renseignez l'adresse complète de chaque page. Une ligne vide n'est pas affichée.
    $reseaux = array_filter([
        ['nom' => 'Facebook',  'icon' => 'fa-facebook-f', 'url' => ''],
        ['nom' => 'Instagram', 'icon' => 'fa-instagram',  'url' => ''],
        ['nom' => 'YouTube',   'icon' => 'fa-youtube',    'url' => ''],
    ], fn ($r) => $r['url'] !== '');

    $cfGroups = [
        ['cf-g1', 'Le club', [
            ['Présentation et historique', 'about'],
            ['Informations du club', 'public.pages.index'],
            ['L\'équipe du club', 'team.index'],
            ['Installations', 'public.installations.index'],
            ['Galeries photo', 'galleries.index'],
            ['Revue de presse', 'press'],
            ['Contact', 'contact'],
        ]],
        ['cf-g2', 'Nager au CNBB', [
            ['Groupes et horaires', 'schedule'],
            ['Le parcours du nageur', 'parcours'],
            ['S\'inscrire au club', 'pricing'],
            ['Calendrier des compétitions', 'competitions.index'],
            ['Records', 'records.index'],
            ['Ranking du club', 'club-rankings.index'],
        ]],
        ['cf-g3', 'Ressources', [
            ['Actualités', 'posts.public.index'],
            ['Infos pratiques', 'public.fiches.index'],
            ['Ressources à télécharger', 'ebook.index'],
            ['Au fil de l\'eau', 'public.videos.index'],
            ['Outils & calculateurs', 'tools.index'],
            ['Liens utiles', 'links.index'],
            ['Partenaires', 'partners.index'],
            ['Boutique', 'shop.index'],
            ['Guide d\'utilisation', 'guide'],
            ['Rechercher', 'search'],
        ]],
    ];
@endphp

<style>
    .cf { --cf-bg: #12344d; --cf-accent: #efa525; --cf-text: #d9e6ef; --cf-muted: #a9c1d2;
        background: var(--cf-bg); color: var(--cf-text); margin-top: 3rem;
        border: 16px solid var(--cf-accent); border-top-color: #f0f1f0; border-bottom-color: #f0f1f0; }
    .cf a { color: #fff; }
    .cf-cta { background: rgba(239, 165, 37, .14); border-bottom: 1px solid rgba(255, 255, 255, .08); }
    .cf-cta__inner { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; padding-top: 1.25rem; padding-bottom: 1.25rem; }
    .cf-cta__text { margin: 0; font-size: 1.05rem; font-weight: 600; color: #fff; }
    .cf-cta__actions { display: flex; flex-wrap: wrap; gap: .6rem; }
    .cf-btn { display: inline-block; font-weight: 700; padding: .6rem 1.15rem; border-radius: 10px; text-decoration: none; border: 2px solid transparent; line-height: 1.2; }
    .cf-btn--sm { padding: .4rem .9rem; font-size: .9rem; }
    .cf .cf-btn--orange { background: var(--cf-accent); color: #1c2111; }
    .cf .cf-btn--orange:hover, .cf .cf-btn--orange:focus-visible { background: #d98e10; color: #1c2111; }
    .cf .cf-btn--light { background: #fff; color: var(--cf-bg); }
    .cf .cf-btn--light:hover, .cf .cf-btn--light:focus-visible { background: #f0f1f0; color: var(--cf-bg); }
    .cf .cf-btn--ghost { border-color: rgba(255, 255, 255, .75); color: #fff; }
    .cf .cf-btn--ghost:hover, .cf .cf-btn--ghost:focus-visible { background: #000; border-color: #000; color: #fff; }
    .cf-main { padding: 2.5rem 0 2rem; }
    .cf-brand { display: inline-block; margin-bottom: .9rem; }
    .cf-brand img { max-width: 180px; height: auto; background: #fff; border-radius: 14px; padding: 6px; }
    .cf-about { font-size: .95rem; margin-bottom: .9rem; max-width: 26rem; }
    .cf-address { font-style: normal; font-size: .92rem; margin-bottom: 1rem; }
    .cf-address span { display: block; margin-bottom: .25rem; }
    .cf-address i { width: 1.2rem; color: var(--cf-accent); }
    .cf .cf-address a { color: var(--cf-text); text-decoration: none; }
    .cf .cf-address a:hover, .cf .cf-address a:focus-visible { color: #fff; text-decoration: underline; }
    .cf-app { background: rgba(255, 255, 255, .06); border-left: 3px solid var(--cf-accent); border-radius: 10px; padding: .8rem 1rem; margin-bottom: 1.1rem; max-width: 26rem; display: flex; flex-direction: column; gap: .2rem; }
    .cf-app strong { color: #fff; }
    .cf-app span { font-size: .88rem; color: var(--cf-muted); }
    .cf-app__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-top: .4rem; }
    .cf .cf-link-strong { font-weight: 700; text-decoration: none; font-size: .9rem; }
    .cf .cf-link-strong:hover, .cf .cf-link-strong:focus-visible { text-decoration: underline; }
    .cf-social { display: flex; gap: .5rem; }
    .cf .cf-social a { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: rgba(255, 255, 255, .1); text-decoration: none; transition: background .15s; }
    .cf .cf-social a:hover, .cf .cf-social a:focus-visible { background: #000; }
    .cf-title { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--cf-accent); margin-bottom: .8rem; }
    .cf-links { list-style: none; padding: 0; margin: 0; }
    .cf-links li { margin-bottom: .5rem; }
    .cf .cf-links a { color: var(--cf-text); text-decoration: none; }
    .cf .cf-links a:hover, .cf .cf-links a:focus-visible { color: #fff; text-decoration: underline; text-underline-offset: 3px; }
    .cf-toggle { width: 100%; display: flex; justify-content: space-between; align-items: center; background: none; border: 0; border-bottom: 1px solid rgba(255, 255, 255, .12); color: #fff; font: inherit; text-transform: uppercase; letter-spacing: .08em; padding: .75rem 0; }
    .cf-toggle::after { content: "+"; font-size: 1.2rem; line-height: 1; color: var(--cf-accent); }
    .cf-toggle:not(.collapsed)::after { content: "−"; }
    /* Ordinateur et tablette : titres et listes visibles ; téléphone : accordéons (+ / −) */
    .cf-toggle { display: none; }
    @media (min-width: 768px) { .cf .cf-links.collapse { display: block; height: auto !important; visibility: visible; } }
    @media (max-width: 767.98px) {
        .cf-title__text { display: none; }
        .cf-toggle { display: flex; }
        .cf { border-width: 8px; }
        .cf-main .row { --bs-gutter-y: 0; }
        .cf-title { margin-bottom: 0; }
        .cf-links { padding: .4rem 0 .6rem; }
        .cf-main .cf-col-about { margin-bottom: 1rem; }
    }
    .cf-bottom { background: #000; color: #fff; padding: 1rem 0 .8rem; }
    .cf-bottom__inner { display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; justify-content: space-between; }
    .cf-legal { display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; list-style: none; padding: 0; margin: 0; font-size: .9rem; }
    .cf .cf-legal a, .cf .cf-legal button { color: #fff; text-decoration: none; background: none; border: 0; padding: 0; font: inherit; }
    .cf .cf-legal a:hover, .cf .cf-legal a:focus-visible, .cf .cf-legal button:hover { text-decoration: underline; color: var(--cf-accent); }
    .cf-top { background: none; border: 1px solid rgba(255, 255, 255, .5); color: #fff; border-radius: 8px; padding: .3rem .8rem; font-size: .88rem; }
    .cf-top:hover, .cf-top:focus-visible { background: var(--cf-accent); border-color: var(--cf-accent); color: #1c2111; }
    .cf-credit { margin: .7rem 0 0; font-size: .82rem; color: #c9c9c9; }
    .cf .cf-credit a { color: #fff; font-weight: 700; }
    .cf .cf-credit a:hover, .cf .cf-credit a:focus-visible { color: var(--cf-accent); }
    /* Pas de barre mobile par-dessus les crédits */
    @media (max-width: 991.98px) { .cf-bottom { padding-bottom: calc(.8rem + env(safe-area-inset-bottom)); } }
</style>

<footer class="cf" aria-label="Pied de page">

    {{-- 1. Appel à l'action selon le visiteur --}}
    <div class="cf-cta">
        <div class="container-lg cf-cta__inner">
            @auth
                <p class="cf-cta__text">Bon retour{{ auth()->user()->first_name ? ', ' . auth()->user()->first_name : '' }} ! Retrouvez vos séances, convocations et messages du club.</p>
                <div class="cf-cta__actions">
                    <a href="{{ get_dashboard_route() }}" class="cf-btn cf-btn--light">Mon espace</a>
                </div>
            @else
                <p class="cf-cta__text">Rejoignez le CNBB : école de natation, perfectionnement, compétition et natation loisir à Bressuire.</p>
                <div class="cf-cta__actions">
                    <a href="{{ route('pricing') }}" class="cf-btn cf-btn--orange">S'inscrire au club</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="cf-btn cf-btn--ghost">Créer un compte</a>
                    @endif
                </div>
            @endauth
        </div>
    </div>

    {{-- 2 et 3. Présentation et colonnes de liens --}}
    <div class="cf-main">
        <div class="container-lg">
            <div class="row g-4">
                <div class="col-lg-4 cf-col-about">
                    <a href="{{ route('home') }}" class="cf-brand">
                        <img src="{{ asset('assets/images/logo/cnbb-logo-800.png') }}" alt="CNBB — Cercle des Nageurs du Bocage Bressuirais, accueil" loading="lazy">
                    </a>
                    <p class="cf-about">Club de natation de Bressuire depuis 1954, affilié à la Fédération Française de Natation.</p>
                    <address class="cf-address">
                        <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i>40 boulevard de la République, 79300 Bressuire</span>
                        <span><i class="fas fa-phone" aria-hidden="true"></i><a href="tel:+33602350843">06 02 35 08 43</a></span>
                        <span><i class="fas fa-envelope" aria-hidden="true"></i><a href="mailto:cnbb079@gmail.com">cnbb079@gmail.com</a></span>
                    </address>

                    {{-- Application : bouton d'installation direct (Android / Chrome / Edge), sinon page d'explication --}}
                    <div class="cf-app" id="cfApp">
                        <strong>L'application CNBB</strong>
                        <span>Accès rapide depuis l'écran d'accueil de votre téléphone, avec les notifications du club.</span>
                        <div class="cf-app__actions">
                            <button type="button" class="cf-btn cf-btn--orange cf-btn--sm" id="cfInstall" hidden>Installer</button>
                            <a href="{{ route('app.install') }}" class="cf-link-strong">Comment l'installer →</a>
                        </div>
                    </div>

                    @if (count($reseaux) > 0)
                        <div class="cf-social" role="group" aria-label="Le CNBB sur les réseaux sociaux">
                            @foreach ($reseaux as $r)
                                <a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $r['nom'] }} du club (nouvel onglet)" title="{{ $r['nom'] }}">
                                    <i class="fab {{ $r['icon'] }}" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                @foreach ($cfGroups as [$id, $title, $links])
                    <div class="col-md-4 col-lg-{{ $loop->first ? '3' : ($loop->last ? '3' : '2') }}">
                        <nav aria-labelledby="{{ $id }}-title">
                            <h2 class="cf-title" id="{{ $id }}-title">
                                <span class="cf-title__text">{{ $title }}</span>
                                <button class="cf-toggle collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $id }}" aria-expanded="false" aria-controls="{{ $id }}">{{ $title }}</button>
                            </h2>
                            <ul class="cf-links collapse" id="{{ $id }}">
                                @foreach ($links as [$label, $routeName])
                                    @if (Route::has($routeName))
                                        <li><a href="{{ route($routeName) }}">{{ $label }}</a></li>
                                    @endif
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 4. Barre du bas : liens légaux une seule fois --}}
    <div class="cf-bottom">
        <div class="container-lg cf-bottom__inner">
            <p class="mb-0">&copy; {{ date('Y') }} Cercle des Nageurs du Bocage Bressuirais. Tous droits réservés.</p>
            <nav aria-label="Informations légales">
                <ul class="cf-legal">
                    <li><a href="{{ route('legal') }}">Mentions légales</a></li>
                    <li><a href="{{ route('privacy') }}">Confidentialité</a></li>
                    <li><a href="{{ route('cookies') }}">Cookies</a></li>
                    <li><a href="{{ route('accessibility') }}">Accessibilité</a></li>
                    <li><a href="{{ route('sections') }}">Toutes les rubriques</a></li>
                    @if (! empty($gaId))
                        <li><a href="{{ route('cookies') }}" data-cookie-settings>Gérer les cookies</a></li>
                    @endif
                </ul>
            </nav>
            <button type="button" class="cf-top" id="cfTop">↑ Haut de page</button>
        </div>
        <div class="container-lg">
            <p class="cf-credit">
                Conception et développement
                <a href="https://nataswim.fr" target="_blank" rel="noopener noreferrer">Hassan EL HAOUAT DigitalSOSwim<span class="visually-hidden"> (nouvel onglet)</span></a>
                ·
                <a href="https://mycreanet.com/realisations-projets/" target="_blank" rel="noopener noreferrer">MyCreaNet Agency<span class="visually-hidden"> (nouvel onglet)</span></a>
            </p>
        </div>
    </div>
</footer>

<script>
// Pied de page : retour en haut ; bouton « Installer » si le navigateur le permet (et pas déjà installée)
(() => {
    document.getElementById('cfTop')?.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });

    const box = document.getElementById('cfApp'), btn = document.getElementById('cfInstall');
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (standalone && box) { box.hidden = true; return; }
    if (!btn) return;
    const show = () => { if (window.cnbbInstallPrompt) btn.hidden = false; };
    document.addEventListener('cnbb:installable', show);
    show();
    btn.addEventListener('click', async () => {
        const prompt = window.cnbbInstallPrompt;
        if (!prompt) return;
        prompt.prompt();
        try { await prompt.userChoice; } catch (e) {}
        window.cnbbInstallPrompt = null;
        btn.hidden = true;
    });
    window.addEventListener('appinstalled', () => { if (box) box.hidden = true; });
})();
</script>
