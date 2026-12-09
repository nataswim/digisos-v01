/*
 * Notifications de l'application CNBB (Web Push), sur toutes les pages (inclus par layouts/partials/pwa-head).
 *  - Téléphone déjà autorisé : l'abonnement est (re)fait et rattaché au compte connecté sans rien demander
 *    (notifications actives par défaut dès que le téléphone les a autorisées une fois).
 *  - Application installée et notifications jamais demandées : bandeau « Activer les notifications »
 *    (« Plus tard » = redemander dans 7 jours). Le téléphone exige un toucher pour donner l'autorisation.
 *  - Blocs [data-push-panel] (Mes notifications, tableau de bord) : boutons Activer / Désactiver sur ce téléphone.
 * Visiteur sans compte : le téléphone ne reçoit que les infos du club envoyées à tous.
 */
(function () {
    var meta = document.querySelector('meta[name="cnbb-push-key"]');
    var csrf = document.querySelector('meta[name="csrf-token"]');
    if (!meta || !meta.content || !csrf) return;
    var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    if (!supported) return;

    var KEY = meta.content;
    var who = meta.dataset.user || 'guest';
    var SUB_URL = meta.dataset.subscribe;
    var UNSUB_URL = meta.dataset.unsubscribe;
    var DISMISS = 'cnbb_push_later';
    var SYNC = 'cnbb_push_sync';
    var installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    function get(store, k) { try { return store.getItem(k); } catch (e) { return null; } }
    function set(store, k, v) { try { store.setItem(k, v); } catch (e) {} }

    function toUint8(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4);
        var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    }
    function send(url, method, body) {
        return fetch(url, {
            method: method, credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf.content },
            body: JSON.stringify(body)
        });
    }
    function registration() {
        return navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function () { return navigator.serviceWorker.ready; });
    }
    function save(sub) {
        return send(SUB_URL, 'POST', sub.toJSON()).then(function (r) {
            if (!r.ok) throw new Error('serveur');
            set(sessionStorage, SYNC, who);
            document.dispatchEvent(new CustomEvent('cnbb:push', { detail: true }));
            return true;
        });
    }
    function subscribe() {
        return Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') return false;
            return registration().then(function (reg) {
                return reg.pushManager.getSubscription().then(function (sub) {
                    return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toUint8(KEY) });
                });
            }).then(save);
        });
    }
    function unsubscribe() {
        return registration().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
            if (!sub) return;
            return send(UNSUB_URL, 'DELETE', { endpoint: sub.endpoint }).then(function () { return sub.unsubscribe(); });
        }).then(function () { document.dispatchEvent(new CustomEvent('cnbb:push', { detail: false })); });
    }
    function current() {
        if (Notification.permission !== 'granted') return Promise.resolve(null);
        return registration().then(function (reg) { return reg.pushManager.getSubscription(); });
    }

    // Téléphone autorisé : rattache l'abonnement au compte (une fois par session et par compte),
    // et dans l'application installée, réabonne sans rien demander si l'abonnement a disparu.
    function sync() {
        if (Notification.permission !== 'granted') return Promise.resolve();
        return registration().then(function (reg) {
            return reg.pushManager.getSubscription().then(function (sub) {
                if (sub) {
                    return get(sessionStorage, SYNC) === who ? null : save(sub);
                }
                if (installed && get(localStorage, 'cnbb_push_off') !== '1') {
                    return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toUint8(KEY) }).then(save);
                }
            });
        });
    }

    // Blocs avec boutons Activer / Désactiver
    function panels() {
        var list = document.querySelectorAll('[data-push-panel]');
        if (!list.length) return;
        current().then(function (sub) {
            list.forEach(function (panel) {
                var on = panel.querySelector('[data-push-enable]');
                var off = panel.querySelector('[data-push-disable]');
                var status = panel.querySelector('[data-push-status]');
                var hideWhenOn = panel.hasAttribute('data-push-hide-when-on');
                var initial = status ? status.innerHTML : '';
                function render(active) {
                    var denied = Notification.permission === 'denied';
                    if (on) on.hidden = active || denied;
                    if (off) off.hidden = !active;
                    if (status) {
                        status.innerHTML = denied
                            ? 'Les notifications sont <strong>bloquées</strong> pour ce site : autorisez-les dans les réglages du téléphone.'
                            : (active ? '<i class="fas fa-circle-check text-success me-1" aria-hidden="true"></i>Les notifications sont <strong>activées</strong> sur ce téléphone.' : initial);
                    }
                    // Bloc du tableau de bord : affiché par sa propre page, seulement caché ici une fois activé
                    if (hideWhenOn) { if (active) panel.hidden = true; } else { panel.hidden = false; }
                }
                render(!!sub);
                document.addEventListener('cnbb:push', function (e) { render(!!e.detail); });
                if (on) on.addEventListener('click', function () {
                    on.disabled = true;
                    try { localStorage.removeItem('cnbb_push_off'); } catch (e) {}
                    subscribe().then(function (ok) { render(!!ok); })
                        .catch(function () { if (status) status.textContent = 'Activation impossible : vérifiez que les notifications sont autorisées pour ce site.'; })
                        .finally(function () { on.disabled = false; });
                });
                if (off) off.addEventListener('click', function () {
                    set(localStorage, 'cnbb_push_off', '1'); // ne pas réabonner automatiquement
                    unsubscribe().then(function () { render(false); });
                });
            });
        }).catch(function () {});
    }

    // Bandeau dans l'application installée
    function banner() {
        if (!installed || Notification.permission !== 'default') return;
        if (document.getElementById('push-box')) return; // page /application : bouton déjà présent
        if (Number(get(localStorage, DISMISS) || 0) > Date.now()) return;

        var box = document.createElement('div');
        box.className = 'cnbb-push-banner';
        box.setAttribute('role', 'region');
        box.setAttribute('aria-label', 'Notifications du club');
        box.innerHTML = '<span class="cnbb-push-banner__icon" aria-hidden="true"><i class="fas fa-bell"></i></span>'
            + '<div class="cnbb-push-banner__body"><strong>Activer les notifications</strong>'
            + '<span>' + (who === 'guest'
                ? 'Recevez les informations du club sur ce téléphone.'
                : 'Convocations, séances annulées, messages et infos du club sur ce téléphone.') + '</span>'
            + '<div class="cnbb-push-banner__actions"><button type="button" data-yes>Activer</button>'
            + '<button type="button" data-no>Plus tard</button></div></div>';
        document.body.appendChild(box);
        var nav = document.querySelector('.mobile-bottom-nav');
        if (nav && getComputedStyle(nav).display !== 'none') box.classList.add('cnbb-push-banner--above-nav');
        box.querySelector('[data-yes]').addEventListener('click', function () {
            box.remove();
            subscribe().catch(function () {});
        });
        box.querySelector('[data-no]').addEventListener('click', function () {
            set(localStorage, DISMISS, String(Date.now() + 7 * 24 * 3600 * 1000));
            box.remove();
        });
    }

    window.addEventListener('load', function () {
        sync().catch(function () {});
        panels();
        setTimeout(banner, 1500);
    });
})();
