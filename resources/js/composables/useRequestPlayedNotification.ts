import { computed, ref, watch } from 'vue';
import { useXlocalPlayer } from '@/composables/useXlocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

export interface PendingRequest {
    stationId: number;
    stationName: string;
    title: string;
    artist: string;
    artworkUrl: string | null;
    stationSlug: string | null;
    stationLogoUrl: string | null;
    registeredAt: number;
}

export interface PlayedRequest {
    stationId: number;
    stationName: string;
    title: string;
    artist: string;
    artworkUrl: string | null;
    stationSlug: string | null;
    stationLogoUrl: string | null;
    isPastPlayed?: boolean;
}

const PENDING_KEY = 'stream_xlocal_pending_request';
const PLAYED_KEY = 'stream_xlocal_played_request';
const BACKGROUND_POLL_MS = 15000;

const pendingRequest = ref<PendingRequest | null>(null);
const playedRequest = ref<PlayedRequest | null>(null);

// Load initial values from localStorage (client-side only)
if (typeof window !== 'undefined') {
    try {
        const pending = localStorage.getItem(PENDING_KEY);

        if (pending) {
            pendingRequest.value = JSON.parse(pending);
        }

        const played = localStorage.getItem(PLAYED_KEY);

        if (played) {
            playedRequest.value = JSON.parse(played);
        }
    } catch {
        // fail-silent
    }
}

function savePending(request: PendingRequest | null): void {
    pendingRequest.value = request;

    if (typeof window !== 'undefined') {
        try {
            if (request) {
                localStorage.setItem(PENDING_KEY, JSON.stringify(request));
            } else {
                localStorage.removeItem(PENDING_KEY);
            }
        } catch {
            // fail-silent
        }
    }
}

function savePlayed(request: PlayedRequest | null): void {
    playedRequest.value = request;

    if (typeof window !== 'undefined') {
        try {
            if (request) {
                localStorage.setItem(PLAYED_KEY, JSON.stringify(request));
            } else {
                localStorage.removeItem(PLAYED_KEY);
            }
        } catch {
            // fail-silent
        }
    }
}

function normalize(s: string | null | undefined): string {
    if (s == null) {
        return '';
    }

    return s.trim().toLowerCase();
}

export function matchTrack(
    pending: PendingRequest,
    title: string | null | undefined,
    artist: string | null | undefined,
): boolean {
    if (!title && !artist) {
        return false;
    }

    const a = normalize(pending.artist);
    const t = normalize(pending.title);
    const ma = normalize(artist);
    const mt = normalize(title);

    if (!a && !t) {
        return false;
    }

    const artistMatch =
        !a || !ma || a === ma || ma.includes(a) || a.includes(ma);
    const titleMatch =
        !t || !mt || t === mt || mt.includes(t) || t.includes(mt);

    return artistMatch && titleMatch;
}

function checkAndSetPlayed(
    pending: PendingRequest,
    title: string | null | undefined,
    artist: string | null | undefined,
    artworkUrl?: string | null,
    isPastPlayed?: boolean,
): boolean {
    if (!matchTrack(pending, title, artist)) {
        return false;
    }

    const payload: PlayedRequest = {
        stationId: pending.stationId,
        stationName: pending.stationName,
        stationSlug: pending.stationSlug,
        stationLogoUrl: pending.stationLogoUrl,
        title: pending.title,
        artist: pending.artist,
        artworkUrl: artworkUrl ?? pending.artworkUrl,
        isPastPlayed: isPastPlayed ?? false,
    };

    savePending(null);

    if (typeof window === 'undefined') {
        savePlayed(payload);

        return true;
    }

    requestAnimationFrame(() => {
        savePlayed(payload);

        if ('Notification' in window && Notification.permission === 'granted') {
            try {
                const n = new Notification('Your request is playing', {
                    body: `${payload.stationName}: ${payload.artist} – ${payload.title}`,
                    icon: payload.artworkUrl ?? undefined,
                });

                n.onclick = () => {
                    window.focus();
                    n.close();

                    if (payload.stationSlug) {
                        window.location.href = getPublicStationUrl({
                            slug: payload.stationSlug,
                        });
                    }
                };
            } catch {
                // fail-silent
            }
        }
    });

    return true;
}

const { state: playerState } = useXlocalPlayer();
let backgroundTimer: ReturnType<typeof setInterval> | null = null;

function runMatchForStation(
    title: string | null | undefined,
    artist: string | null | undefined,
    artworkUrl?: string | null,
    isPastPlayed?: boolean,
): boolean {
    const pending = pendingRequest.value;

    if (!pending) {
        return false;
    }

    return checkAndSetPlayed(pending, title, artist, artworkUrl, isPastPlayed);
}

// Background matching: poll metadata if the user is not actively listening to this station
function startBackgroundPoll(): void {
    if (backgroundTimer) {
        return;
    }

    const pending = pendingRequest.value;

    if (!pending) {
        return;
    }

    async function poll() {
        const p = pendingRequest.value;

        if (!p) {
            return;
        }

        // If the user is currently tuned in to the requested station, active watch handles it.
        if (
            playerState.station &&
            String(playerState.station.id) === String(p.stationId) &&
            playerState.isPlaying
        ) {
            return;
        }

        try {
            const res = await fetch(`/radio/${p.stationId}/metadata`);

            if (res.ok) {
                const data = await res.json();

                if (data) {
                    // 1. Check if currently playing matches
                    if (data.song) {
                        const matched = runMatchForStation(
                            data.song,
                            data.artist,
                            data.artwork_url,
                            false,
                        );

                        if (matched) {
                            return;
                        }
                    }

                    // 2. Check if it is in history
                    if (Array.isArray(data.history)) {
                        for (const hist of data.history) {
                            if (!hist) {
                                continue;
                            }

                            const song = hist.song;
                            const title =
                                typeof song === 'string'
                                    ? song
                                    : (song?.title ?? hist.title ?? hist.text);
                            const artist =
                                typeof song === 'object'
                                    ? (song?.artist ?? hist.artist)
                                    : (hist.artist ?? '');
                            const artwork =
                                typeof song === 'object'
                                    ? (song?.art || song?.artwork_url || data.artwork_url)
                                    : data.artwork_url;

                            if (title || artist) {
                                const matched = runMatchForStation(
                                    title,
                                    artist,
                                    artwork,
                                    true,
                                );

                                if (matched) {
                                    return;
                                }
                            }
                        }
                    }

                    // 3. Fallback: if not queued, not playing, and not in history, and >20 min has passed
                    const isQueued =
                        Array.isArray(data.queue) &&
                        data.queue.some((qItem: any) => {
                            const song = qItem?.song;

                            return (
                                song && matchTrack(p, song.title, song.artist)
                            );
                        });

                    if (
                        !isQueued &&
                        Date.now() - p.registeredAt > 20 * 60 * 1000
                    ) {
                        const payload: PlayedRequest = {
                            stationId: p.stationId,
                            stationName: p.stationName,
                            stationSlug: p.stationSlug,
                            stationLogoUrl: p.stationLogoUrl,
                            title: p.title,
                            artist: p.artist,
                            artworkUrl: p.artworkUrl,
                            isPastPlayed: true,
                        };
                        savePending(null);
                        savePlayed(payload);
                    }
                }
            }
        } catch {
            // fail-silent
        }
    }

    poll();
    backgroundTimer = setInterval(poll, BACKGROUND_POLL_MS);
}

function stopBackgroundPoll(): void {
    if (backgroundTimer) {
        clearInterval(backgroundTimer);
        backgroundTimer = null;
    }
}

// Active matching: watch the radio player store metadata
watch(
    () => ({
        stationId: playerState.station?.id,
        title: playerState.metadata.title,
        artist: playerState.metadata.artist,
        artworkUrl: playerState.metadata.artworkUrl,
    }),
    ({ stationId, title, artist, artworkUrl }) => {
        const pending = pendingRequest.value;

        if (!pending || String(pending.stationId) !== String(stationId)) {
            return;
        }

        runMatchForStation(title, artist, artworkUrl);
    },
    { deep: true },
);

watch(
    pendingRequest,
    (next) => {
        const hasPending = next !== null;
        const onOther =
            !playerState.station ||
            playerState.station.id !== next?.stationId ||
            !playerState.isPlaying;

        if (hasPending && onOther) {
            startBackgroundPoll();
        } else {
            stopBackgroundPoll();
        }
    },
    { deep: true },
);

watch(
    () => ({
        stationId: playerState.station?.id,
        isPlaying: playerState.isPlaying,
    }),
    () => {
        const pending = pendingRequest.value;
        const hasPending = pending !== null;
        const onOther =
            !playerState.station ||
            playerState.station.id !== pending?.stationId ||
            !playerState.isPlaying;

        if (hasPending && onOther) {
            startBackgroundPoll();
        } else {
            stopBackgroundPoll();
        }
    },
    { deep: true, immediate: true },
);

// One-off check on initialization to see if the request played while offline/away
if (typeof window !== 'undefined') {
    setTimeout(async () => {
        const pending = pendingRequest.value;

        if (!pending) {
            return;
        }

        try {
            const res = await fetch(`/radio/${pending.stationId}/metadata`);

            if (res.ok) {
                const data = await res.json();

                if (data) {
                    if (
                        data.song &&
                        matchTrack(pending, data.song, data.artist)
                    ) {
                        checkAndSetPlayed(
                            pending,
                            data.song,
                            data.artist,
                            data.artwork_url,
                            false,
                        );

                        return;
                    }

                    if (Array.isArray(data.history)) {
                        for (const hist of data.history) {
                            const song = hist?.song;

                            if (
                                song &&
                                matchTrack(pending, song.title, song.artist)
                            ) {
                                checkAndSetPlayed(
                                    pending,
                                    song.title,
                                    song.artist,
                                    song.artwork_url,
                                    true,
                                );

                                return;
                            }
                        }
                    }
                }
            }
        } catch {
            // fail-silent
        }
    }, 1000);
}

export function useRequestPlayedNotification() {
    function registerRequest(
        stationId: number,
        stationName: string,
        title: string,
        artist: string,
        artworkUrl?: string | null,
        stationSlug?: string | null,
        stationLogoUrl?: string | null,
    ) {
        if (pendingRequest.value !== null) {
            return;
        }

        savePending({
            stationId,
            stationName,
            title,
            artist,
            artworkUrl: artworkUrl ?? null,
            stationSlug: stationSlug ?? null,
            stationLogoUrl: stationLogoUrl ?? null,
            registeredAt: Date.now(),
        });
    }

    function dismiss(): void {
        savePlayed(null);
    }

    async function requestNotificationPermission(): Promise<NotificationPermission> {
        if (typeof window === 'undefined' || !('Notification' in window)) {
            return 'denied';
        }

        if (Notification.permission !== 'default') {
            return Notification.permission;
        }

        return await Notification.requestPermission();
    }

    return {
        pendingRequest: computed(() => pendingRequest.value),
        playedRequest: computed(() => playedRequest.value),
        registerRequest,
        dismiss,
        requestNotificationPermission,
        hasPlayedRequestToShow: computed(() => playedRequest.value !== null),
    };
}
