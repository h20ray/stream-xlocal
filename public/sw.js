const CACHE_NAME = 'stream-xlocal-cache-v1';
const OFFLINE_URL = '/offline';

const ASSETS_TO_CACHE = [
    OFFLINE_URL,
    '/favicon.ico',
    '/favicon.svg',
    '/manifest.json'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE);
        })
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
                })
            );
        })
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

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                // If response is successful, cache static assets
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
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseToCache);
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
                    if (event.request.mode === 'navigate' || event.request.headers.get('accept')?.includes('text/html')) {
                        return caches.match(OFFLINE_URL).then((offlineResponse) => {
                            return (
                                offlineResponse ||
                                new Response(
                                    '<!DOCTYPE html><html><head><title>Offline</title></head><body><h1>Offline</h1><p>You are currently offline.</p></body></html>',
                                    {
                                        status: 503,
                                        headers: { 'Content-Type': 'text/html' },
                                    }
                                )
                            );
                        });
                    }

                    return new Response('Service Unavailable', {
                        status: 503,
                        statusText: 'Service Unavailable',
                    });
                });
            })
    );
});
