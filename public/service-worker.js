/**
 * service-worker.js
 * ----------------------------------------------------------------------------
 * Estrategias:
 *  - Network First para navegación, vistas y assets: intenta red, cachea la
 *    respuesta y usa la caché cuando no hay conexión.
 *  - Network Only para /api: las peticiones de sincronización nunca se
 *    sirven desde caché.
 */
'use strict';

const CACHE_VERSION = 'cosecha-cb-v19';
const CACHE_NAME = 'cosecha-cb-cache-' + CACHE_VERSION;
const LAST_NAVIGATION_KEY = 'cosecha-cb-last-navigation';

const PRECACHE_PATHS = [
    './manifest.json',
    './offline.html',
    './js/offline-auth.js?v=14',
    './js/nfc-service.js?v=15',
    './js/nfc-encryption.js?v=15',
    './js/offline-sync.js?v=16',
    './js/offline-lotes.js?v=15',
    './js/offline-cortadores.js?v=19',
    './js/pwa-update.js?v=17',
    './js/vendor/alpine.min.js?v=14',
    './js/vendor/tailwindcss.js?v=14',
    './js/vendor/bcrypt.min.js?v=14',
    './icons/icon-192.png',
    './icons/icon-512.png',
    './icons/icon-512-maskable.png',
];

function scopeUrl(path) {
    return new URL(path, self.registration.scope).toString();
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) =>
            Promise.allSettled(
                PRECACHE_PATHS.map((path) => {
                    const isRemote = path.startsWith('http');
                    const url = isRemote ? path : scopeUrl(path);
                    const requestInit = { cache: 'reload' };

                    if (isRemote) {
                        // Los CDN se cachean como respuestas opacas para que
                        // Tailwind/Alpine estén disponibles offline.
                        requestInit.mode = 'no-cors';
                    }

                    return fetch(new Request(url, requestInit))
                        .then((response) => {
                            if (response && (response.ok || response.type === 'opaque')) {
                                return cache.put(url, response);
                            }

                            return undefined;
                        })
                        .catch(() => undefined);
                })
            )
        )
        .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys.map((key) => {
                        if (key !== CACHE_NAME) {
                            return caches.delete(key);
                        }

                        return undefined;
                    })
                )
            )
            .then(() => self.clients.claim())
            .then(() => self.clients.matchAll({
                includeUncontrolled: true,
                type: 'window',
            }))
            .then((clients) => {
                if (self.navigator && self.navigator.onLine === false) {
                    return undefined;
                }

                return Promise.all(
                    clients.map((client) => {
                        if (typeof client.navigate !== 'function') {
                            return undefined;
                        }

                        return client.navigate(client.url).catch(() => undefined);
                    })
                );
            })
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Network Only para la API.
    if (url.pathname.includes('/api/')) {
        return;
    }

    // El panel administrativo consulta estado y contenido en vivo: siempre red.
    if (url.pathname.endsWith('/admin/estado') || url.pathname.endsWith('/admin/panel')) {
        return;
    }

    if (request.method !== 'GET') {
        return;
    }

    event.respondWith(networkFirst(request));
});

async function networkFirst(request) {
    const cache = await caches.open(CACHE_NAME);

    try {
        const response = await fetch(request);

        if (response && (response.ok || response.type === 'opaque')) {
            cache.put(request, response.clone()).catch(() => undefined);

            // Guarda la última vista visitada para poder abrir la PWA sin
            // conexión incluso cuando el start_url del manifest es la raíz.
            if (request.mode === 'navigate') {
                cache.put(LAST_NAVIGATION_KEY, response.clone()).catch(() => undefined);
            }
        }

        return response;
    } catch (error) {
        let cached = await cache.match(request);

        if (!cached && request.mode === 'navigate') {
            cached = await cache.match(LAST_NAVIGATION_KEY);
        }

        if (cached) {
            return cached;
        }

        if (request.mode === 'navigate') {
            const offline = await cache.match(scopeUrl('./offline.html'));

            if (offline) {
                return offline;
            }
        }

        return new Response('Sin conexión y sin copia local disponible.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
    }
}

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});
