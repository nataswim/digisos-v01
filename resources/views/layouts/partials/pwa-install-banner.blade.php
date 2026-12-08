{{--
    Bandeau « Installer l'application CNBB » en bas de l'écran, sur téléphone et tablette seulement.
    Affiché par public/js/pwa-install.js après 30 secondes passées sur le site (cumulées d'une page à l'autre) :
    - Android (Chrome, Edge, Samsung Internet) : bouton « Installer » = fenêtre d'installation du navigateur ;
    - iPhone / iPad : mini-guide en 2 étapes (Partager, puis « Sur l'écran d'accueil ») ;
    - jamais si l'application est installée ou ouverte depuis son icône, ni sur la page /application ;
    - attend que le bandeau des cookies soit fermé ; « Plus tard » = pas avant 3 jours.
--}}
@unless (request()->routeIs('app.install'))
<div id="pwaBanner" class="pwa-banner" role="region" aria-label="Installer l'application CNBB" hidden>
    <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="pwa-banner__icon" width="48" height="48">
    <div class="pwa-banner__body">
        <strong class="pwa-banner__title">Installez l'application CNBB</strong>

        {{-- Android --}}
        <p class="pwa-banner__text" data-pwa="prompt">Le club sur votre écran d'accueil : horaires, compétitions, messages et notifications.</p>

        {{-- iPhone / iPad (Safari) --}}
        <ol class="pwa-banner__steps" data-pwa="ios" hidden>
            <li>Appuyez sur <strong>Partager</strong> <i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i> dans Safari</li>
            <li>Choisissez <strong>« Sur l'écran d'accueil »</strong></li>
        </ol>

        <div class="pwa-banner__actions">
            <button type="button" class="pwa-banner__btn pwa-banner__btn--install" data-pwa="install">Installer</button>
            <a href="{{ route('app.install') }}" class="pwa-banner__btn pwa-banner__btn--more" data-pwa="more">En savoir plus</a>
            <button type="button" class="pwa-banner__btn pwa-banner__btn--later" data-pwa="later">Plus tard</button>
        </div>
    </div>
</div>

<style>
    .pwa-banner {
        position: fixed; left: 50%; transform: translateX(-50%); z-index: 10000; /* au-dessus du bouton de partage */
        bottom: calc(12px + env(safe-area-inset-bottom, 0px)); width: calc(100% - 20px); max-width: 520px;
        display: flex; gap: .75rem; align-items: flex-start;
        background: #fff; color: #1c2111; border-radius: 14px; padding: .85rem .9rem;
        border-top: 4px solid #efa525; box-shadow: 0 10px 30px rgb(0 0 0 / 28%);
        animation: pwaBannerUp .35s ease-out;
    }
    .pwa-banner[hidden] { display: none; }
    .pwa-banner.pwa-banner--above-nav { bottom: calc(76px + env(safe-area-inset-bottom, 0px)); }
    .pwa-banner__icon { width: 48px; height: 48px; border-radius: 12px; flex: none; }
    .pwa-banner__body { flex: 1; min-width: 0; }
    .pwa-banner__title { display: block; font-size: 1rem; margin-bottom: .2rem; }
    .pwa-banner__text { font-size: .86rem; margin: 0 0 .65rem; color: #4b5563; }
    .pwa-banner__steps { font-size: .86rem; margin: 0 0 .65rem; padding-left: 1.2rem; }
    .pwa-banner__steps li { margin-bottom: .15rem; }
    .pwa-banner__actions { display: flex; gap: .45rem; flex-wrap: wrap; }
    .pwa-banner__btn { border: 0; border-radius: 10px; padding: .5rem .75rem; font-weight: 700; font-size: .85rem; cursor: pointer; text-decoration: none; line-height: 1.2; }
    .pwa-banner__btn--install { background: linear-gradient(135deg, #ff8a00, #ff3d00); color: #fff; }
    .pwa-banner__btn--more { background: #2f80b8; color: #fff; }
    .pwa-banner__btn--more:hover, .pwa-banner__btn--more:focus-visible { background: #24679a; color: #fff; }
    .pwa-banner__btn--later { background: #eef1f4; color: #33475b; }
    .pwa-banner__icon { width: 44px; height: 44px; }
    /* Pendant l'invitation, le bouton de partage flottant est masqué pour ne pas couvrir le bandeau */
    body.pwa-banner-open .social-share-sticky { display: none !important; }
    @keyframes pwaBannerUp { from { opacity: 0; transform: translate(-50%, 20px); } to { opacity: 1; transform: translate(-50%, 0); } }
    @media (prefers-reduced-motion: reduce) { .pwa-banner { animation: none; } }
    @media print { .pwa-banner { display: none !important; } }
</style>

<script src="{{ asset('js/pwa-install.js') . '?v=' . filemtime(public_path('js/pwa-install.js')) }}" defer></script>
@endunless
