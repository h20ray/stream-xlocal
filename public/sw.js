const CACHE_NAME = 'stream-xlocal-cache-v3';
const OFFLINE_URL = '/offline';
const MAX_DYNAMIC_CACHE_ENTRIES = 100;

const ASSETS_TO_CACHE = [OFFLINE_URL, '/favicon.svg'];

async function trimCache(cache, maxEntries) {
    const keys = await cache.keys();
    if (keys.length <= maxEntries) {
        return;
    }

    const overflow = keys.length - maxEntries;
    for (let i = 0; i < overflow; i++) {
        const key = keys[i];
        const pathname = new URL(key.url).pathname;
        if (ASSETS_TO_CACHE.includes(pathname)) {
            continue;
        }
        await cache.delete(key);
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE);
        }),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                }),
            );
        }),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    // We only intercept GET requests
    if (event.request.method !== 'GET') {
        return;
    }

    // Only handle http/https requests (ignore chrome-extension, etc.)
    if (!event.request.url.startsWith('http')) {
        return;
    }

    const url = new URL(event.request.url);

    // Never intercept cross-origin requests (external streams, artwork, CDNs, fonts)
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache or intercept the service worker script itself
    if (url.pathname === '/sw.js') {
        return;
    }

    // Skip streaming audio endpoints, live event streams, analytics/API requests, hot-reload servers, admin paths, and dynamic game/currency actions
    if (
        url.pathname.includes('/api/') ||
        url.pathname.includes('/live/') ||
        url.pathname.includes('/stream') ||
        url.pathname.includes('/broadcaster') ||
        url.pathname.includes('hot-update') ||
        url.port === '5173' || // Vite dev server
        url.pathname.startsWith('/admin/') ||
        url.pathname.startsWith('/partner/') ||
        url.pathname.includes('/packs/open') ||
        url.pathname.includes('/currency/')
    ) {
        return;
    }

    // Network-first for manifest.json so admin PWA setting updates take effect immediately
    if (url.pathname === '/manifest.json') {
        event.respondWith(
            fetch(event.request)
                .then((response) => {
                    if (response.status === 200) {
                        const responseToCache = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseToCache);
                        });
                    }
                    return response;
                })
                .catch(() =>
                    caches.match(event.request).then(
                        (cached) =>
                            cached ||
                            new Response('Service Unavailable', {
                                status: 503,
                                statusText: 'Service Unavailable',
                            }),
                    ),
                ),
        );
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                // If response is successful, cache same-origin static assets
                const isStaticAsset =
                    url.pathname.startsWith('/build/') ||
                    url.pathname.startsWith('/fonts/') ||
                    url.pathname.endsWith('.png') ||
                    url.pathname.endsWith('.jpg') ||
                    url.pathname.endsWith('.jpeg') ||
                    url.pathname.endsWith('.svg') ||
                    url.pathname.endsWith('.woff2') ||
                    url.pathname.endsWith('.css') ||
                    url.pathname.endsWith('.js');

                if (response.status === 200 && isStaticAsset) {
                    const responseToCache = response.clone();
                    caches.open(CACHE_NAME).then(async (cache) => {
                        await cache.put(event.request, responseToCache);
                        await trimCache(cache, MAX_DYNAMIC_CACHE_ENTRIES);
                    });
                }
                return response;
            })
            .catch(() => {
                // Network failed. Check caches
                return caches.match(event.request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }

                    // For page navigation requests, return the offline page or fallback HTML response
                    if (
                        event.request.mode === 'navigate' ||
                        event.request.headers
                            .get('accept')
                            ?.includes('text/html')
                    ) {
                        return caches
                            .match(OFFLINE_URL)
                            .then((offlineResponse) => {
                                return (
                                    offlineResponse ||
                                    new Response(
                                        '<!DOCTYPE html><html><head><title>Offline</title></head><body><h1>Offline</h1><p>You are currently offline.</p></body></html>',
                                        {
                                            status: 503,
                                            headers: {
                                                'Content-Type': 'text/html',
                                            },
                                        },
                                    )
                                );
                            });
                    }

                    return new Response('Service Unavailable', {
                        status: 503,
                        statusText: 'Service Unavailable',
                    });
                });
            }),
    );
});
