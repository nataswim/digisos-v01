{{-- Application installable (PWA) : manifeste, icônes iPhone, service worker. À inclure dans le <head>. --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('images/pwa/apple-touch-icon.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="CNBB">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<script>
    // Garde l'invitation d'installation d'Android pour le bouton « Installer l'application ».
    window.cnbbInstallPrompt = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        window.cnbbInstallPrompt = e;
        document.dispatchEvent(new Event('cnbb:installable'));
    });
    // Application installée (bandeau, page /application ou menu du navigateur) : plus de bandeau d'installation
    window.addEventListener('appinstalled', function () { try { localStorage.setItem('cnbb_pwa_installed', '1'); } catch (e) {} });
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
        try { localStorage.setItem('cnbb_pwa_installed', '1'); } catch (e) {}
    }
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }
</script>
