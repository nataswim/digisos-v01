@extends('layouts.public')

@section('title', "L'application du club")
@section('meta_description', "Installez l'application du CNBB sur votre téléphone Android ou iPhone : calendrier, horaires, messages, convocations et notifications du club.")

@section('content')

<section class="pt-5 pb-4 app-head">
    <div class="container-lg">
        <h1 class="fw-bold mb-4">L'application du CNBB</h1>
        <div class="d-flex flex-wrap gap-3">
            <button type="button" class="btn btn-lg app-btn app-btn--install" id="pwa-install">
                <i class="fas fa-download me-2" aria-hidden="true"></i>Installer l'application
            </button>
            <span class="btn btn-lg app-btn app-btn--install d-none" id="pwa-installed" aria-disabled="true">
                <i class="fas fa-check me-2" aria-hidden="true"></i>Application installée
            </span>
            <a href="#notifications" class="btn btn-lg app-btn app-btn--notif">
                <i class="fas fa-bell me-2" aria-hidden="true"></i>Notifications
            </a>
        </div>
    </div>
</section>

<section class="py-5 bg-aqua-light" id="installer">
    <div class="container-lg">
        <h2 class="title-aqua-secondary mb-2"><i class="fas fa-mobile-screen me-2" aria-hidden="true"></i>Installer en 3 gestes</h2>
        <p class="text-muted mb-4">Rien à télécharger dans un store : l'application, c'est le site du club, avec les mêmes informations et votre compte habituel.</p>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card-aqua h-100 p-4 pwa-os" id="pwa-android">
                    <h3 class="h5 fw-bold mb-3"><i class="fab fa-android me-2 text-success" aria-hidden="true"></i>Téléphone Android</h3>
                    <ol class="mb-3 ps-3">
                        <li class="mb-2">Ouvrez <strong>natation-bressuire.fr</strong> avec <strong>Chrome</strong>.</li>
                        <li class="mb-2">Touchez <strong>« Installer l'application »</strong> en haut de cette page, ou le menu <i class="fas fa-ellipsis-vertical" aria-label="trois points"></i> puis <strong>« Installer l'application »</strong> (ou « Ajouter à l'écran d'accueil »).</li>
                        <li>Confirmez : l'icône <strong>CNBB</strong> apparaît sur l'écran d'accueil.</li>
                    </ol>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-aqua h-100 p-4 pwa-os" id="pwa-ios">
                    <h3 class="h5 fw-bold mb-3"><i class="fab fa-apple me-2" aria-hidden="true"></i>iPhone</h3>
                    <ol class="mb-3 ps-3">
                        <li class="mb-2">Ouvrez <strong>natation-bressuire.fr</strong> avec <strong>Safari</strong>.</li>
                        <li class="mb-2">Touchez le bouton <strong>Partager</strong> <i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i> en bas de l'écran.</li>
                        <li>Choisissez <strong>« Sur l'écran d'accueil »</strong>, puis <strong>« Ajouter »</strong>.</li>
                    </ol>
                    <p class="small text-muted mb-0">
                        <i class="fas fa-circle-info me-1" aria-hidden="true"></i>
                        Pour les notifications sur iPhone : iOS 16.4 ou plus récent, et ouvrir l'application depuis l'icône de l'écran d'accueil.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" id="notifications">
    <div class="container-lg">
        <h2 class="title-aqua-secondary mb-2"><i class="fas fa-bell me-2" aria-hidden="true"></i>Notifications</h2>

        @if (! $publicKey)
            <div class="alert alert-info">Les notifications seront bientôt disponibles.</div>
        @else
            <div class="card-aqua p-4 mb-4" id="push-box" data-key="{{ $publicKey }}"
                 data-subscribe="{{ route('push.subscribe') }}" data-unsubscribe="{{ route('push.unsubscribe') }}" @auth data-test="{{ route('push.test') }}" @endauth>
                <h3 class="h5 fw-bold mb-3">Sur ce téléphone</h3>
                @guest
                    <p class="small text-muted mb-3">
                        Sans compte, vous recevez les <strong>informations du club</strong>.
                        Connectez-vous pour recevoir aussi vos messages, les convocations de vos nageurs et les rappels de séance.
                    </p>
                @endguest
                <p class="mb-3" id="push-status" role="status">Vérification…</p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-dark btn-lg d-none" id="push-on">
                        <i class="fas fa-bell me-2" aria-hidden="true"></i>Activer les notifications
                    </button>
                    @auth
                        <button type="button" class="btn btn-outline-dark d-none" id="push-test">
                            <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Envoyer un essai
                        </button>
                    @endauth
                    <button type="button" class="btn btn-outline-danger d-none" id="push-off">
                        <i class="fas fa-bell-slash me-2" aria-hidden="true"></i>Désactiver sur ce téléphone
                    </button>
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-outline-dark"><i class="fas fa-circle-user me-2" aria-hidden="true"></i>Me connecter</a>
                    @endguest
                </div>
            </div>
        @endif

        @auth
            <div class="row g-4">
                <div class="col-lg-7">
                    <form method="POST" action="{{ route('push.preferences') }}" class="card-aqua p-4 h-100">
                        @csrf @method('PUT')
                        <h3 class="h5 fw-bold mb-3">Je veux recevoir</h3>
                        @foreach ($types as $key => $label)
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" name="types[]" value="{{ $key }}" id="type-{{ $key }}" @checked($preferences[$key] ?? true)>
                                <label class="form-check-label" for="type-{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <button class="btn btn-dark mt-3"><i class="fas fa-check me-2" aria-hidden="true"></i>Enregistrer</button>
                    </form>
                </div>
                <div class="col-lg-5">
                    <div class="card-aqua p-4 h-100">
                        <h3 class="h5 fw-bold mb-3">Mes téléphones abonnés</h3>
                        @forelse ($devices as $device)
                            <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                                <div>
                                    <i class="fas {{ str_contains($device->device, 'Android') ? 'fa-mobile-screen' : (str_contains($device->device, 'iPhone') ? 'fa-mobile' : 'fa-laptop') }} me-2" aria-hidden="true"></i>{{ $device->device ?: 'Appareil' }}
                                    <div class="small text-muted">Depuis le {{ $device->created_at->format('d/m/Y') }}</div>
                                </div>
                                <form method="POST" action="{{ route('push.unsubscribe') }}">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="id" value="{{ $device->id }}">
                                    <button class="btn btn-sm btn-outline-danger" aria-label="Retirer {{ $device->device }}"><i class="fas fa-xmark" aria-hidden="true"></i></button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted mb-0">Aucun téléphone pour le moment.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endauth

        <p class="small text-muted mt-4 mb-0">
            <i class="fas fa-lock me-1" aria-hidden="true"></i>
            Par discrétion, les notifications de messages ne montrent ni le sujet ni le contenu : il faut ouvrir l'application pour les lire.
            Sur un téléphone partagé, pensez à désactiver les notifications avant de prêter l'appareil.
        </p>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var isIos = /iPhone|iPad|iPod/.test(navigator.userAgent);
    var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

    // Installation
    var install = document.getElementById('pwa-install');
    var installed = document.getElementById('pwa-installed');
    if (standalone) { installed.classList.remove('d-none'); install.classList.add('d-none'); }
    // Android : fenêtre d'installation du téléphone ; sinon (iPhone…) : on descend aux étapes
    install.addEventListener('click', function () {
        if (!window.cnbbInstallPrompt) {
            document.getElementById('installer').scrollIntoView({ behavior: 'smooth' });
            return;
        }
        window.cnbbInstallPrompt.prompt();
        window.cnbbInstallPrompt.userChoice.then(function (r) {
            window.cnbbInstallPrompt = null;
            if (r.outcome === 'accepted') { install.classList.add('d-none'); installed.classList.remove('d-none'); }
        });
    });
    // Mettre en avant les étapes du téléphone utilisé
    var mine = document.getElementById(isIos ? 'pwa-ios' : (/Android/.test(navigator.userAgent) ? 'pwa-android' : ''));
    if (mine) { mine.classList.add('pwa-os--mine'); }

    // Notifications
    var box = document.getElementById('push-box');
    if (!box) { return; }
    var status = document.getElementById('push-status');
    var on = document.getElementById('push-on'), off = document.getElementById('push-off'), test = document.getElementById('push-test');
    var token = document.querySelector('meta[name="csrf-token"]').content;

    function show(text, buttons) {
        status.innerHTML = text;
        [on, off, test].forEach(function (b) { if (b) { b.classList.toggle('d-none', buttons.indexOf(b) === -1); } });
    }
    function key(b64) {
        var p = '='.repeat((4 - b64.length % 4) % 4), raw = atob((b64 + p).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    }
    function send(url, method, body) {
        return fetch(url, { method: method, credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: body ? JSON.stringify(body) : null });
    }
    function active() {
        show('<i class="fas fa-circle-check text-success me-1"></i> Les notifications sont <strong>activées</strong> sur ce téléphone.', [test, off]);
    }

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        show(isIos && !standalone
            ? "Sur iPhone, installez d'abord l'application (étapes ci-dessus), puis <strong>ouvrez-la depuis l'icône CNBB</strong> de l'écran d'accueil et revenez sur cette page."
            : "Ce navigateur ne permet pas les notifications. Essayez avec Chrome (Android) ou Safari (iPhone).", []);
        return;
    }
    if (Notification.permission === 'denied') {
        show("Les notifications sont <strong>bloquées</strong> pour ce site dans les réglages du téléphone. Autorisez-les dans les réglages, puis revenez ici.", []);
        return;
    }

    navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
        reg.pushManager.getSubscription().then(function (sub) {
            if (sub) {
                send(box.dataset.subscribe, 'POST', sub.toJSON()); // rattache le téléphone au compte connecté
                active();
            } else {
                show("Les notifications ne sont pas encore activées sur ce téléphone.", [on]);
            }
        });

        on.addEventListener('click', function () {
            on.disabled = true;
            try { localStorage.removeItem('cnbb_push_off'); } catch (e) {}
            Notification.requestPermission().then(function (perm) {
                if (perm !== 'granted') { throw new Error('refus'); }
                return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key(box.dataset.key) });
            }).then(function (sub) {
                return send(box.dataset.subscribe, 'POST', sub.toJSON());
            }).then(function (r) {
                if (!r.ok) { throw new Error('serveur'); }
                active();
            }).catch(function () {
                show("Activation impossible. Vérifiez que les notifications sont autorisées pour ce site, puis réessayez.", [on]);
            }).finally(function () { on.disabled = false; });
        });

        off.addEventListener('click', function () {
            try { localStorage.setItem('cnbb_push_off', '1'); } catch (e) {}
            reg.pushManager.getSubscription().then(function (sub) {
                if (!sub) { return; }
                return send(box.dataset.unsubscribe, 'DELETE', { endpoint: sub.endpoint }).then(function () { return sub.unsubscribe(); });
            }).then(function () { show("Les notifications sont désactivées sur ce téléphone.", [on]); });
        });

        if (test) test.addEventListener('click', function () {
            test.disabled = true;
            send(box.dataset.test, 'POST').then(function (r) { return r.json(); }).then(function (d) {
                status.innerHTML = d.sent > 0
                    ? '<i class="fas fa-circle-check text-success me-1"></i> Essai envoyé : la notification arrive dans quelques secondes.'
                    : "L'essai n'a pas pu être remis. Désactivez puis réactivez les notifications.";
            }).finally(function () { setTimeout(function () { test.disabled = false; }, 3000); });
        });
    });
})();
</script>
@endpush

@push('styles')
<style>
    .pwa-os--mine { outline: 3px solid #000; outline-offset: -3px; }
    .app-btn { min-height: 56px; padding: 0 28px; border: 0; border-radius: 14px; color: #fff !important;
               font-weight: 700; display: inline-flex; align-items: center; box-shadow: 0 6px 18px rgba(0,0,0,.18); }
    .app-btn--install { background: linear-gradient(135deg, #ff8a00, #ff3d00); }
    .app-btn--notif { background: linear-gradient(135deg, #00b4ff, #0066ff); }
    .app-btn:hover, .app-btn:focus-visible { color: #fff; filter: brightness(1.08); transform: translateY(-1px); }
    @media (max-width: 575.98px) { .app-head .app-btn { width: 100%; justify-content: center; } }
</style>
@endpush
@endsection
