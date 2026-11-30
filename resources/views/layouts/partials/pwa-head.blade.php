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
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }
</script>
