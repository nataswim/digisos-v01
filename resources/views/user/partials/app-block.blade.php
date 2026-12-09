{{-- Haut du tableau de bord adhérent :
     - navigateur (application non installée) : « Installez l'application CNBB » (bouton Android, guide iPhone, page /application) ;
     - application installée : « Activer les notifications » tant qu'elles ne sont pas actives sur ce téléphone (boutons : public/js/push.js).
     Tout est caché par défaut : le script choisit le bloc à afficher. --}}
<section id="app-block" class="mb-4" aria-label="Application CNBB" hidden>
    <div class="app-block app-block--install" data-app-install hidden>
        <img src="{{ asset('images/pwa/icon-192.png') }}" alt="" class="app-block-logo" width="52" height="52">
        <div class="flex-fill app-block-text">
            <h2 class="h6 fw-bold mb-1">Installez l'application CNBB</h2>
            <p class="mb-0 small">Le club sur votre écran d'accueil : horaires, convocations, messages, et les notifications sur votre téléphone.</p>
            <p class="mb-0 small mt-1" data-app-ios hidden>
                Sur iPhone / iPad, dans Safari : touchez <strong>Partager</strong> <i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i>
                puis <strong>« Sur l'écran d'accueil »</strong>.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="app-block-btn app-block-btn--install" data-app-install-btn hidden>Installer</button>
            <a href="{{ route('app.install') }}" class="app-block-btn app-block-btn--more">Comment l'installer</a>
        </div>
    </div>

    <div class="app-block app-block--notify" data-push-panel data-push-hide-when-on data-app-notify hidden>
        <span class="app-block-icon" aria-hidden="true"><i class="fas fa-bell"></i></span>
        <div class="flex-fill app-block-text">
            <h2 class="h6 fw-bold mb-1">Activer les notifications</h2>
            <p class="mb-0 small" data-push-status>Convocations, séances annulées, messages et infos du club directement sur ce téléphone, même application fermée.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="app-block-btn app-block-btn--notify" data-push-enable>Activer les notifications</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-push-disable hidden>Désactiver</button>
        </div>
    </div>
</section>

@push('styles')
<style>
    .app-block { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 1rem; border-radius: 16px; padding: 1rem 1.15rem; color: #1c2111; box-shadow: 0 4px 14px rgb(0 0 0 / 10%); }
    .app-block[hidden] { display: none; }
    .app-block--install { background: linear-gradient(135deg, #fff4dd, #ffe2b0); border-left: 6px solid #efa525; }
    .app-block--notify { background: linear-gradient(135deg, #e6f4ff, #cfe8fb); border-left: 6px solid #2f80b8; }
    .app-block-text { min-width: 0; }
    @media (max-width: 767.98px) {
        .app-block { grid-template-columns: auto 1fr; gap: .75rem 1rem; }
        .app-block > div:last-child { grid-column: 1 / -1; }
        .app-block-logo, .app-block-icon { width: 44px; height: 44px; align-self: start; }
    }
    .app-block-logo { width: 52px; height: 52px; border-radius: 14px; flex: none; }
    .app-block-icon { flex: none; width: 52px; height: 52px; border-radius: 14px; background: #2f80b8; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; }
    .app-block-btn { border: 0; border-radius: 12px; padding: .6rem 1.1rem; font-weight: 700; font-size: .92rem; color: #fff !important; text-decoration: none; display: inline-flex; align-items: center; }
    .app-block-btn--install { background: linear-gradient(135deg, #ff8a00, #ff3d00); }
    .app-block-btn--more { background: #2f80b8; }
    .app-block-btn--notify { background: linear-gradient(135deg, #00b4ff, #0066ff); }
    .app-block-btn:hover, .app-block-btn:focus-visible { filter: brightness(1.08); }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var section = document.getElementById('app-block');
    if (!section) return;
    var installBox = section.querySelector('[data-app-install]');
    var notifyBox = section.querySelector('[data-app-notify]');
    var installBtn = section.querySelector('[data-app-install-btn]');
    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    var installed = false;
    try { installed = standalone || localStorage.getItem('cnbb_pwa_installed') === '1'; } catch (e) { installed = standalone; }

    if (installed) {
        // Application installée : le bloc « Activer » n'apparaît que si le téléphone accepte les notifications
        // et qu'elles ne sont pas encore actives (public/js/push.js le cache dès qu'elles le sont)
        var ok = document.querySelector('meta[name="cnbb-push-key"]') && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        if (!ok) return;
        section.hidden = false;
        if (Notification.permission === 'granted') {
            navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); })
                .then(function (sub) { notifyBox.hidden = !!sub; });
        } else {
            notifyBox.hidden = false;
        }
        return;
    }

    // Navigateur : invitation à installer
    section.hidden = false;
    installBox.hidden = false;
    var ua = navigator.userAgent;
    var isIOS = /iPad|iPhone|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    if (isIOS) installBox.querySelector('[data-app-ios]').hidden = false;
    function showBtn() { if (window.cnbbInstallPrompt) installBtn.hidden = false; }
    document.addEventListener('cnbb:installable', showBtn);
    showBtn();
    installBtn.addEventListener('click', function () {
        var p = window.cnbbInstallPrompt;
        if (!p) { window.location.href = @json(route('app.install')); return; }
        p.prompt();
        p.userChoice.then(function (c) {
            window.cnbbInstallPrompt = null;
            if (c && c.outcome === 'accepted') { try { localStorage.setItem('cnbb_pwa_installed', '1'); } catch (e) {} section.hidden = true; }
        });
    });
})();
</script>
@endpush
