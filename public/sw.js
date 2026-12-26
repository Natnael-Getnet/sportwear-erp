/*
 * Service worker: makes the app installable and shows a friendly page when offline.
 *
 * On purpose it does NOT keep invoices, stock or any other page on the phone:
 * pages always come from the server, so you never see old stock numbers.
 * Only the built CSS/JS/fonts (/build/..., file names change on every build) are cached.
 *
 * Change VERSION to force phones to drop the old cache.
 */
const VERSION = 'v2';
const CACHE = `natty-erp-${VERSION}`;
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll([OFFLINE_URL])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin) return;

    // Pages: always the network. No connection -> the offline page.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Built assets never change (hashed names): cache first, so the app opens fast.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                }
                return response;
            })),
        );
    }
});
