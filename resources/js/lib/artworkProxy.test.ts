import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const EXTERNAL = 'https://cdn.example.com/art/live-100x100bb.jpg';

function jsonResponse(body: unknown): Response {
    return new Response(JSON.stringify(body), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
    });
}

describe('proxyArtwork', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        localStorage.removeItem('xlocal_artwork_proxy_cache');
        // The module is imported per-test so resetModules() can simulate page
        // reloads cleanly; clear the cache via the fresh instance's API.
        vi.resetModules();
        vi.restoreAllMocks();
    });

    afterEach(() => {
        vi.runOnlyPendingTimers();
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('returns the same-origin /storage/ URL without POSTing', async () => {
        const { proxyArtwork } = await import('./artworkProxy');
        const fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);

        const result = await proxyArtwork('/storage/artwork/abc.jpg');

        expect(result).toBe('/storage/artwork/abc.jpg');
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('returns the original URL for a same-origin absolute URL', async () => {
        const { proxyArtwork } = await import('./artworkProxy');
        const fetchMock = vi.fn();
        vi.stubGlobal('fetch', fetchMock);

        const url = `${window.location.origin}/art.jpg`;
        const result = await proxyArtwork(url);

        expect(result).toBe(url);
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('POSTs once and reuses the resolved URL for a duplicate call', async () => {
        const { proxyArtwork } = await import('./artworkProxy');
        const fetchMock = vi.fn().mockResolvedValue(
            jsonResponse({
                local_url: '/storage/artwork/abc.jpg',
                proxied: true,
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const first = await proxyArtwork(EXTERNAL);
        const second = await proxyArtwork(EXTERNAL);

        expect(first).toBe('/storage/artwork/abc.jpg');
        expect(second).toBe('/storage/artwork/abc.jpg');
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('persists a successful proxied resolution to localStorage and reuses it across a page reload', async () => {
        // A fresh Response per call — a Response body can only be read once,
        // and a reload may re-fetch the same URL.
        const fetchMock = vi.fn(async () =>
            jsonResponse({
                local_url: '/storage/artwork/persist.jpg',
                proxied: true,
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        let mod = await import('./artworkProxy');
        const first = await mod.proxyArtwork(EXTERNAL);
        expect(first).toBe('/storage/artwork/persist.jpg');
        expect(fetchMock).toHaveBeenCalledTimes(1);

        // The persistence is debounced — flush it so localStorage is written
        // before we simulate a reload.
        mod.flushArtworkProxyCache();

        // A full page reload clears module memory but keeps localStorage.
        // Re-importing the module fresh re-runs loadPersisted() → the resolved
        // URL must be reused WITHOUT a new POST.
        vi.resetModules();
        mod = await import('./artworkProxy');
        const second = await mod.proxyArtwork(EXTERNAL);

        expect(second).toBe('/storage/artwork/persist.jpg');
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('re-proxies after the persisted entry expires (TTL)', async () => {
        // A fresh Response per call — a Response body can only be read once.
        const fetchMock = vi.fn(async () =>
            jsonResponse({
                local_url: '/storage/artwork/persist.jpg',
                proxied: true,
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        let mod = await import('./artworkProxy');
        await mod.proxyArtwork(EXTERNAL);
        expect(fetchMock).toHaveBeenCalledTimes(1);
        mod.flushArtworkProxyCache();

        // Simulate a reload: the fresh module re-reads localStorage and must
        // reuse the entry WITHOUT a new POST.
        vi.resetModules();
        mod = await import('./artworkProxy');
        await mod.proxyArtwork(EXTERNAL);
        expect(fetchMock).toHaveBeenCalledTimes(1);

        // Now age the stored entry beyond the 30-day TTL and reload again.
        const stored = JSON.parse(
            localStorage.getItem('xlocal_artwork_proxy_cache') ?? '[]',
        ) as Array<[string, string, number]>;
        const aged = stored.map(([key, localUrl]) => [
            key,
            localUrl,
            Date.now() - 31 * 24 * 60 * 60 * 1000,
        ]);
        localStorage.setItem(
            'xlocal_artwork_proxy_cache',
            JSON.stringify(aged),
        );

        vi.resetModules();
        mod = await import('./artworkProxy');
        const afterExpiry = await mod.proxyArtwork(EXTERNAL);

        // TTL expired → must re-POST.
        expect(afterExpiry).toBe('/storage/artwork/persist.jpg');
        expect(fetchMock).toHaveBeenCalledTimes(2);
    });

    it('does not cache proxied:false fallback responses', async () => {
        const { clearArtworkProxyCache, proxyArtwork } =
            await import('./artworkProxy');
        const fetchMock = vi
            .fn()
            .mockResolvedValue(
                jsonResponse({ local_url: EXTERNAL, proxied: false }),
            );
        vi.stubGlobal('fetch', fetchMock);

        const first = await proxyArtwork(EXTERNAL);
        expect(first).toBe(EXTERNAL);

        clearArtworkProxyCache();
        const second = await proxyArtwork(EXTERNAL);
        expect(second).toBe(EXTERNAL);
        expect(fetchMock).toHaveBeenCalledTimes(2);
    });

    it('handles localStorage being unavailable (SSR / private mode)', async () => {
        const { proxyArtwork } = await import('./artworkProxy');
        // Remove the localStorage global entirely — the module must not throw.
        vi.stubGlobal('localStorage', undefined);

        const fetchMock = vi.fn().mockResolvedValue(
            jsonResponse({
                local_url: '/storage/artwork/ssr.jpg',
                proxied: true,
            }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const result = await proxyArtwork(EXTERNAL);

        expect(result).toBe('/storage/artwork/ssr.jpg');
    });

    it('prunes the persisted cache at MAX_ENTRIES', async () => {
        // proxyArtwork POSTs to /radio/artwork/proxy with the external URL in
        // the request body — so the mock must read init.body, not the fetch URL.
        const fetchMock = vi.fn(
            (_input: RequestInfo | URL, init?: RequestInit) => {
                const body = JSON.parse(String(init?.body)) as { url: string };
                const key = new URL(body.url).pathname;

                return Promise.resolve(
                    jsonResponse({
                        local_url: `/storage/artwork/${key}.jpg`,
                        proxied: true,
                    }),
                );
            },
        );
        vi.stubGlobal('fetch', fetchMock);

        const mod = await import('./artworkProxy');

        for (let i = 0; i < 250; i++) {
            await mod.proxyArtwork(
                `https://cdn.example.com/art/f${i}-100x100bb.jpg`,
            );
        }

        // Persistence is debounced — flush so localStorage reflects the map.
        mod.flushArtworkProxyCache();

        // The persisted map is bounded at 200 entries.
        const stored = JSON.parse(
            localStorage.getItem('xlocal_artwork_proxy_cache') ?? '[]',
        ) as Array<[string, string, number]>;
        expect(stored.length).toBeLessThanOrEqual(200);

        // After a simulated reload the oldest URL (evicted) re-POSTs, while the
        // newest (still cached) does not.
        vi.resetModules();
        const mod2 = await import('./artworkProxy');

        await mod2.proxyArtwork(`https://cdn.example.com/art/f0-100x100bb.jpg`);
        await mod2.proxyArtwork(
            `https://cdn.example.com/art/f249-100x100bb.jpg`,
        );

        // 250 initial + 1 re-POST for the evicted f0; f249 is cached.
        expect(fetchMock).toHaveBeenCalledTimes(251);
    });
});
