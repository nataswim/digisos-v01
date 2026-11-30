/*
 * Service worker de l'application CNBB.
 * - Hors connexion : affiche /offline.html à la place d'une page qui ne se charge pas.
 *   Aucune page du site n'est gardée en cache (données des familles et des comptes).
 * - Notifications : affiche les notifications envoyées par le site et ouvre la bonne page au toucher.
 */
const VERSION = 'cnbb-v1';
const PRECACHE = ['/offline.html', '/images/pwa/icon-192.png', '/images/pwa/badge-96.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET' || req.mode !== 'navigate') {
        return;
    }
    event.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
});

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { body: event.data ? event.data.text() : '' };
    }
    const title = data.title || 'CNBB';
    event.waitUntil(self.registration.showNotification(title, {
        body: data.body || '',
        icon: '/images/pwa/icon-192.png',
        badge: '/images/pwa/badge-96.png',
        tag: data.tag || undefined,
        renotify: !!data.tag,
        data: { url: data.url || '/' },
        lang: 'fr',
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL((event.notification.data && event.notification.data.url) || '/', self.location.origin).href;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            for (const client of list) {
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    return client.focus().then((c) => (c && 'navigate' in c ? c.navigate(url) : null));
                }
            }
            return self.clients.openWindow(url);
        })
    );
});
