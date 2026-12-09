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
{{-- Notifications (public/js/push.js) : abonnement automatique une fois autorisé, bandeau dans l'application, boutons Activer --}}
@php $cnbbPushKey = config('services.webpush.public_key') && config('services.webpush.private_key') ? config('services.webpush.public_key') : null; @endphp
@if ($cnbbPushKey && Route::has('push.subscribe'))
    <meta name="cnbb-push-key" content="{{ $cnbbPushKey }}" data-user="{{ auth()->id() ?? 'guest' }}"
          data-subscribe="{{ route('push.subscribe') }}" data-unsubscribe="{{ route('push.unsubscribe') }}">
    <script src="{{ asset('js/push.js') . '?v=' . filemtime(public_path('js/push.js')) }}" defer></script>
    <style>
        .cnbb-push-banner { position: fixed; left: 50%; transform: translateX(-50%); z-index: 10000; width: calc(100% - 20px); max-width: 520px;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px)); display: flex; gap: .8rem; align-items: flex-start;
            background: #fff; color: #1c2111; border-radius: 14px; padding: .9rem 1rem; border-top: 4px solid #2f80b8; box-shadow: 0 10px 30px rgb(0 0 0 / 28%); }
        .cnbb-push-banner--above-nav { bottom: calc(76px + env(safe-area-inset-bottom, 0px)); }
        .cnbb-push-banner__icon { flex: none; width: 44px; height: 44px; border-radius: 12px; background: #e8f2fa; color: #2f80b8; display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .cnbb-push-banner__body { flex: 1; min-width: 0; }
        .cnbb-push-banner__body strong { display: block; font-size: 1rem; }
        .cnbb-push-banner__body span { display: block; font-size: .86rem; color: #4b5563; margin: .15rem 0 .6rem; }
        .cnbb-push-banner__actions { display: flex; gap: .45rem; flex-wrap: wrap; }
        .cnbb-push-banner__actions button { border: 0; border-radius: 10px; padding: .5rem .9rem; font-weight: 700; font-size: .88rem; }
        .cnbb-push-banner__actions [data-yes] { background: linear-gradient(135deg, #00b4ff, #0066ff); color: #fff; }
        .cnbb-push-banner__actions [data-no] { background: #eef1f4; color: #33475b; }
        @media print { .cnbb-push-banner { display: none !important; } }
    </style>
@endif

