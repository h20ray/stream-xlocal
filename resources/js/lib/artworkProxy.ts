/**
 * Client-side artwork proxy utility.
 *
 * When the player receives an artwork URL from an external source
 * (AzuraCast SSE, polling endpoint, etc.) this module can download and
 * cache it server-side so it is served from the same origin.
 *
 * Same-origin serving fixes:
 *   - Canvas CORS taint  → color extraction in usePlayerTheme works
 *   - External CDN expiry → URL stays valid indefinitely
 *
 * Design:
 *   - In-memory cache keyed on normalised URL (no query string).
 *   - In-flight deduplication via a pending Map — multiple simultaneous
 *     callers for the same URL share one fetch, not N fetches.
 *   - Never throws — returns the original URL as a fallback on any error
 *     so the artwork still displays even if the proxy endpoint is down.
 */

const resolved = new Map<string, string>();
const pending = new Map<string, Promise<string>>();

/**
 * Strip query string and fragment for cache-key normalisation.
 * iTunes CDN paths are stable; only the query params vary.
 */
function normalise(url: string): string {
    try {
        const u = new URL(url);

        return `${u.origin}${u.pathname}`;
    } catch {
        return url;
    }
}

function isSameOrigin(url: string): boolean {
    if (typeof window === 'undefined') {
        return true;
    }

    // Relative paths (starting with /) are always same-origin.
    if (url.startsWith('/')) {
        return true;
    }

    try {
        return new URL(url).origin === window.location.origin;
    } catch {
        return false;
    }
}

/**
 * Proxy an external artwork URL through the backend storage service.
 *
 * Returns:
 *   - The local `/storage/artwork/...` URL when proxying succeeds.
 *   - The original URL as a fallback when it is already same-origin or
 *     when the proxy endpoint fails.
 */
export async function proxyArtwork(
    url: string | null | undefined,
): Promise<string | null> {
    if (!url) {
        return null;
    }

    // Convert local storage paths to relative immediately to avoid cross-origin issues
    const storageIndex = url.indexOf('/storage/');

    if (storageIndex !== -1) {
        return url.substring(storageIndex);
    }

    // Same-origin URLs don't need proxying (station logos, already-stored art).
    if (isSameOrigin(url)) {
        return url;
    }

    const key = normalise(url);

    // Already resolved in this session.
    const hit = resolved.get(key);

    if (hit !== undefined) {
        return hit;
    }

    // In-flight deduplication.
    const inFlight = pending.get(key);

    if (inFlight !== undefined) {
        return inFlight;
    }

    const request = (async (): Promise<string> => {
        try {
            const response = await fetch('/radio/artwork/proxy', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':
                        typeof document !== 'undefined'
                            ? (
                                  document.querySelector(
                                      'meta[name="csrf-token"]',
                                  ) as HTMLMetaElement
                              )?.content || ''
                            : '',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ url }),
            });

            if (!response.ok) {
                return url; // fallback
            }

            const json = (await response.json()) as {
                local_url?: string;
                proxied?: boolean;
            };
            const localUrl = json.local_url ?? url;

            resolved.set(key, localUrl);

            return localUrl;
        } catch {
            return url; // fallback — never throw
        } finally {
            pending.delete(key);
        }
    })();

    pending.set(key, request);

    return request;
}

/** Clear the in-memory cache (useful in tests or after logout). */
export function clearArtworkProxyCache(): void {
    resolved.clear();
    pending.clear();
}
