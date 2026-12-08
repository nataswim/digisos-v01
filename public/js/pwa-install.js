/*
 * Bandeau « Installer l'application CNBB » (voir layouts/partials/pwa-install-banner.blade.php).
 * - téléphone et tablette uniquement (écran tactile), dans le navigateur ;
 * - s'affiche après 30 secondes passées sur le site, temps cumulé d'une page à l'autre (onglet visible) ;
 * - Android : « Installer » ouvre la fenêtre d'installation (beforeinstallprompt, gardé par pwa-head) ;
 * - iPhone / iPad : mini-guide Partager -> « Sur l'écran d'accueil » ;
 * - jamais si l'application est installée / ouverte depuis l'icône ; « Plus tard » = pas avant 3 jours ;
 * - attend que le bandeau des cookies soit fermé.
 */
(function () {
    var banner = document.getElementById('pwaBanner');
    if (!banner) return;

    var DELAY_MS = 30 * 1000;               // 30 secondes sur le site
    var LATER_MS = 3 * 24 * 60 * 60 * 1000; // « Plus tard » : 3 jours
    var K_TIME = 'cnbb_pwa_time';
    var K_LATER = 'cnbb_pwa_later';
    var K_INSTALLED = 'cnbb_pwa_installed';

    function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

    // Application déjà installée ou ouverte depuis son icône : jamais de bandeau
    var standalone = window.matchMedia('(display-mode: standalone)').matches
        || window.matchMedia('(display-mode: fullscreen)').matches
        || window.navigator.standalone === true;
    if (standalone || get(K_INSTALLED) === '1') return;

    // iPhone / iPad (iPadOS se présente comme un Mac tactile)
    var ua = navigator.userAgent;
    var isIOS = /iPad|iPhone|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    var isMobile = isIOS || /Android|Mobi/i.test(ua) || window.matchMedia('(pointer: coarse)').matches;
    if (!isMobile) return;

    var later = parseInt(get(K_LATER) || '0', 10);
    if (later && Date.now() - later < LATER_MS) return;

    var timeOk = false, shown = false;

    function canInstall() { return isIOS || !!window.cnbbInstallPrompt; }
    function cookieBannerOpen() {
        var c = document.querySelector('.cookie-consent');
        return !!(c && !c.hidden && getComputedStyle(c).display !== 'none');
    }
    function bottomNavVisible() {
        var n = document.querySelector('.mobile-bottom-nav');
        return !!(n && getComputedStyle(n).display !== 'none');
    }

    function show() {
        if (shown || !timeOk || !canInstall()) return;
        if (cookieBannerOpen()) { setTimeout(show, 2000); return; }
        shown = true;
        banner.querySelector('[data-pwa="prompt"]').hidden = isIOS;
        banner.querySelector('[data-pwa="ios"]').hidden = !isIOS;
        // Sur iPhone, l'installation se fait depuis le menu Partager de Safari : pas de bouton « Installer »
        banner.querySelector('[data-pwa="install"]').hidden = isIOS;
        banner.classList.toggle('pwa-banner--above-nav', bottomNavVisible());
        banner.hidden = false;
        document.body.classList.add('pwa-banner-open');
    }

    function hide() { banner.hidden = true; document.body.classList.remove('pwa-banner-open'); }

    // Compteur de temps cumulé, seulement quand l'onglet est visible
    var elapsed = parseInt(get(K_TIME) || '0', 10) || 0;
    var timer = null;
    function tick() {
        if (document.visibilityState !== 'visible') return;
        elapsed += 1000;
        set(K_TIME, String(elapsed));
        if (elapsed >= DELAY_MS) { timeOk = true; clearInterval(timer); show(); }
    }
    if (elapsed >= DELAY_MS) { timeOk = true; } else { timer = setInterval(tick, 1000); }

    // L'invitation d'Android peut arriver après les 30 secondes
    document.addEventListener('cnbb:installable', show);
    show();

    banner.querySelector('[data-pwa="install"]').addEventListener('click', function () {
        var prompt = window.cnbbInstallPrompt;
        if (!prompt) { window.location.href = banner.querySelector('[data-pwa="more"]').href; return; }
        prompt.prompt();
        prompt.userChoice.then(function (choice) {
            window.cnbbInstallPrompt = null;               // une invitation ne sert qu'une fois
            if (choice && choice.outcome === 'accepted') set(K_INSTALLED, '1');
            else set(K_LATER, String(Date.now()));         // refus = comme « Plus tard »
            hide();
        }).catch(hide);
    });

    banner.querySelectorAll('[data-pwa="later"]').forEach(function (b) {
        b.addEventListener('click', function () { set(K_LATER, String(Date.now())); hide(); });
    });

    // Installation faite (par le bandeau, la page /application ou le menu du navigateur)
    window.addEventListener('appinstalled', function () { set(K_INSTALLED, '1'); hide(); });
})();
