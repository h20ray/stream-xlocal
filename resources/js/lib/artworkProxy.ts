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

// ── Persisted resolution cache ────────────────────────────────────────────────
// The in-memory `resolved` map is lost on a full page reload (though it
// survives Inertia SPA navigations, since the bundle is not re-evaluated).
// Persist successful proxy resolutions to localStorage so a URL that was
// proxied once stays local across reloads — otherwise a fresh page would
// re-POST /radio/artwork/proxy for every external artwork the moment the
// poller starts.
//
// Entries carry a timestamp so they expire after TTL: the server-side stored
// file can be purged or refreshed at any time (ArtworkStorageService::delete,
// storage cleanup), and a stale local URL served across reloads would 404.
const LS_KEY = 'xlocal_artwork_proxy_cache';
const MAX_ENTRIES = 200;
/** Local /storage/ URLs expire after this many days — re-proxy to refresh. */
const PERSIST_TTL_MS = 30 * 24 * 60 * 60 * 1000;
/** Debounce localStorage writes so N resolutions flush once, not N times. */
const PERSIST_DEBOUNCE_MS = 1000;

type PersistedEntry = [key: string, localUrl: string, savedAt: number];

interface PersistedValue {
    localUrl: string;
    savedAt: number;
}

function isPersistEntry(value: unknown): value is PersistedEntry {
    return (
        Array.isArray(value) &&
        value.length === 3 &&
        typeof value[0] === 'string' &&
        typeof value[1] === 'string' &&
        typeof value[2] === 'number'
    );
}

function loadPersisted(): Map<string, PersistedValue> {
    try {
        if (typeof localStorage === 'undefined') {
            return new Map();
        }

        const raw = localStorage.getItem(LS_KEY);

        if (!raw) {
            return new Map();
        }

        const parsed: unknown = JSON.parse(raw);

        if (!Array.isArray(parsed)) {
            return new Map();
        }

        const now = Date.now();
        const map = new Map<string, PersistedValue>();
        let needsRewrite = false;

        for (const entry of parsed) {
            if (!isPersistEntry(entry)) {
                // Old 2-tuple format or corrupt entry — ignore.
                needsRewrite = true;

                continue;
            }

            const [key, localUrl, savedAt] = entry;

            // Drop expired entries rather than surface them.
            if (now - savedAt > PERSIST_TTL_MS) {
                needsRewrite = true;

                continue;
            }

            map.set(key, { localUrl, savedAt });
        }

        if (needsRewrite) {
            writePersisted(map);
        }

        return map;
    } catch {
        return new Map();
    }
}

let persistDebounceTimer: ReturnType<typeof setTimeout> | null = null;

function writePersisted(map: Map<string, PersistedValue>): void {
    try {
        if (typeof localStorage === 'undefined') {
            return;
        }

        const entries: PersistedEntry[] = [];

        for (const [key, value] of map) {
            entries.push([key, value.localUrl, value.savedAt]);
        }

        localStorage.setItem(LS_KEY, JSON.stringify(entries));
    } catch {
        // Ignore — private mode / quota exceeded.
    }
}

function schedulePersist(): void {
    if (typeof localStorage === 'undefined') {
        return;
    }

    if (persistDebounceTimer !== null) {
        return;
    }

    persistDebounceTimer = setTimeout(() => {
        persistDebounceTimer = null;
        writePersisted(persisted);
    }, PERSIST_DEBOUNCE_MS);
}

const persisted = loadPersisted();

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

    // Resolved in a previous session — restore it to the in-memory map so a
    // later same-page call doesn't re-check localStorage.
    const persistedHit = persisted.get(key);

    if (persistedHit !== undefined) {
        // Refresh the timestamp so actively-used artwork does not expire.
        persistedHit.savedAt = Date.now();
        resolved.set(key, persistedHit.localUrl);

        return persistedHit.localUrl;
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

            // Only persist genuine proxy successes. `proxied:false` means the
            // server returned the original URL (download failed / unsafe) —
            // caching it would just store the external URL, which is pointless.
            if (json.proxied === true && localUrl !== url) {
                persisted.set(key, {
                    localUrl,
                    savedAt: Date.now(),
                });

                // Bound the cache — Map preserves insertion order, so deleting
                // the first key(s) evicts the oldest entries.
                while (persisted.size > MAX_ENTRIES) {
                    const oldest = persisted.keys().next().value as
                        string | undefined;

                    if (oldest === undefined) {
                        break;
                    }

                    persisted.delete(oldest);
                }

                schedulePersist();
            }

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

/**
 * Flush any pending debounced localStorage write immediately. Useful at logout
 * or in tests that need the persisted state synchronously.
 */
export function flushArtworkProxyCache(): void {
    if (persistDebounceTimer !== null) {
        clearTimeout(persistDebounceTimer);
        persistDebounceTimer = null;
        writePersisted(persisted);
    }
}

/** Clear the in-memory + persisted cache (useful in tests or after logout). */
export function clearArtworkProxyCache(): void {
    if (persistDebounceTimer !== null) {
        clearTimeout(persistDebounceTimer);
        persistDebounceTimer = null;
    }

    resolved.clear();
    pending.clear();
    persisted.clear();

    try {
        if (typeof localStorage !== 'undefined') {
            localStorage.removeItem(LS_KEY);
        }
    } catch {
        // Ignore — private mode / storage unavailable.
    }
}
