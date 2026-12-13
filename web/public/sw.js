const CACHE_NAME = 'plumbingpro-pwa-v1';

const scopeUrl = new URL(self.registration.scope);
const OFFLINE_URL = new URL('offline.html', scopeUrl).href;

const PRECACHE_URLS = [
    OFFLINE_URL,
    new URL('assets/css/app.css', scopeUrl).href,
    new URL('assets/js/app.js', scopeUrl).href,
    new URL('assets/js/dashboard.js', scopeUrl).href,
    new URL('assets/js/pwa.js', scopeUrl).href,
    new URL('assets/icons/icon-192.png', scopeUrl).href,
    new URL('assets/icons/icon-512.png', scopeUrl).href
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache sensitive endpoints, backups, PDFs, or REST API mutations/queries
    if (url.pathname.includes('/api/') || url.pathname.includes('/backups/') || url.pathname.includes('/downloads/')) {
        return;
    }

    // Navigation requests: Network-first with Stitch Offline fallback page
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const cached = await cache.match(OFFLINE_URL);
                return cached || new Response('Offline — please reconnect to reach PlumbingPro ERP.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' }
                });
            })
        );
        return;
    }

    // Static assets (CSS/JS/Icons): Cache-first with background refresh
    if (url.pathname.includes('/assets/') || url.pathname.endsWith('offline.html')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                const netFetch = fetch(req).then((res) => {
                    if (res && res.ok) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((c) => c.put(req, clone));
                    }
                    return res;
                }).catch(() => cached);
                return cached || netFetch;
            })
        );
    }
});
