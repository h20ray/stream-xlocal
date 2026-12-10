import { usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import {
    heartbeat as heartbeatRoute,
    pause as pauseRoute,
    start as startRoute,
    stop as stopRoute,
} from '@/routes/api/listening/sessions';

type ListeningSessionState = {
    sessionId: string | null;
    stationId: number | null;
    sequence: number;
    isActive: boolean;
    autoRestart: boolean;
    eligibleSeconds: number;
    points: number;
    xp: number;
    coins: number;
    level: number;
};

const sessionState = reactive<ListeningSessionState>({
    sessionId: null,
    stationId: null,
    sequence: 0,
    isActive: false,
    autoRestart: false,
    eligibleSeconds: 0,
    points: 0,
    xp: 0,
    coins: 0,
    level: 1,
});

let heartbeatTimer: ReturnType<typeof setInterval> | null = null;
const DEFAULT_HEARTBEAT_INTERVAL_MS = 20000; // 20 seconds fallback
let heartbeatIntervalMs = DEFAULT_HEARTBEAT_INTERVAL_MS;

/**
 * Generation counter for session lifecycle requests. A `startSession` response
 * that resolves after a newer `startSession`/`pauseSession`/`stopSession` must
 * not overwrite the newer session state (e.g. rapid station switch) — each
 * async continuation only applies if it still owns the latest generation.
 */
let sessionRequestId = 0;

function readAuthUser(): unknown {
    try {
        return usePage()?.props?.auth?.user ?? null;
    } catch {
        return null;
    }
}

export function useListeningSession() {
    function isAuthenticated(): boolean {
        return Boolean(readAuthUser());
    }

    function clearTimer(): void {
        if (heartbeatTimer) {
            clearInterval(heartbeatTimer);
            heartbeatTimer = null;
        }
    }

    async function startSession(stationId: number | string): Promise<void> {
        if (!isAuthenticated()) {
            return;
        }

        const numericId =
            typeof stationId === 'string' ? parseInt(stationId, 10) : stationId;

        if (isNaN(numericId)) {
            return;
        }

        // Stop any existing session timer
        clearTimer();

        // A fresh start is always an intent to keep listening (play / resume);
        // if the server later expires this session, restart it automatically.
        sessionState.autoRestart = true;

        const requestId = ++sessionRequestId;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content ?? '';

            const res = await fetch(startRoute.url(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ station_id: numericId }),
            });

            if (!res.ok) {
                return;
            }

            const data = await res.json();

            // A newer start/pause/stop superseded this one (e.g. rapid station
            // switch) — do not overwrite the newer session state.
            if (requestId !== sessionRequestId) {
                return;
            }

            if (data.success && data.session) {
                sessionState.sessionId = data.session.id;
                sessionState.stationId = numericId;
                sessionState.sequence = 0;
                sessionState.isActive = true;
                sessionState.eligibleSeconds =
                    data.session.eligible_seconds ?? 0;

                const configuredSeconds = Number(
                    data.heartbeat_interval_seconds,
                );
                heartbeatIntervalMs =
                    Number.isFinite(configuredSeconds) && configuredSeconds >= 5
                        ? configuredSeconds * 1000
                        : DEFAULT_HEARTBEAT_INTERVAL_MS;

                // Start heartbeat loop
                heartbeatTimer = setInterval(
                    sendHeartbeat,
                    heartbeatIntervalMs,
                );
            }
        } catch {
            // Suppress background errors during audio start
        }
    }

    async function sendHeartbeat(): Promise<void> {
        if (
            !sessionState.sessionId ||
            !sessionState.isActive ||
            !isAuthenticated()
        ) {
            return;
        }

        sessionState.sequence += 1;
        const currentSeq = sessionState.sequence;
        const currentSessionId = sessionState.sessionId;
        const requestId = sessionRequestId;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content ?? '';

            const res = await fetch(heartbeatRoute.url(currentSessionId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ sequence: currentSeq }),
            });

            // A newer start/pause/stop superseded this session — ignore.
            if (requestId !== sessionRequestId) {
                return;
            }

            if (!res.ok) {
                if (res.status === 400 || res.status === 404) {
                    // Session expired or invalid on the server. Stop the timer,
                    // then — when the user is still actively listening — start a
                    // fresh session so rewards resume instead of silently dying.
                    clearTimer();
                    sessionState.isActive = false;

                    if (sessionState.autoRestart && isAuthenticated()) {
                        await startSession(sessionState.stationId as number);
                    }
                }

                return;
            }

            const data = await res.json();

            if (data.success) {
                sessionState.eligibleSeconds =
                    data.eligible_seconds ?? sessionState.eligibleSeconds;

                if (data.reward) {
                    if (typeof data.reward.points_awarded === 'number') {
                        sessionState.points += data.reward.points_awarded;
                    }

                    if (typeof data.reward.xp_awarded === 'number') {
                        sessionState.xp += data.reward.xp_awarded;
                    }

                    if (typeof data.reward.coins_awarded === 'number') {
                        sessionState.coins += data.reward.coins_awarded;
                    }

                    if (data.reward.new_level) {
                        sessionState.level = data.reward.new_level;
                    }

                    if (
                        (data.reward.rewarded_chunks ?? 0) > 0 &&
                        typeof window !== 'undefined'
                    ) {
                        window.dispatchEvent(
                            new CustomEvent('xlocal:rewards-awarded', {
                                detail: data.reward,
                            }),
                        );
                    }
                }
            }
        } catch {
            // Suppress transient network heartbeat errors
        }
    }

    async function pauseSession(): Promise<void> {
        clearTimer();

        // Invalidate any in-flight start/heartbeat for the current session.
        sessionRequestId += 1;

        if (
            !sessionState.sessionId ||
            !sessionState.isActive ||
            !isAuthenticated()
        ) {
            return;
        }

        const sid = sessionState.sessionId;
        sessionState.isActive = false;
        sessionState.autoRestart = false;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content ?? '';
            await fetch(pauseRoute.url(sid), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
        } catch {
            // Ignore pause errors
        }
    }

    async function stopSession(): Promise<void> {
        clearTimer();

        // Invalidate any in-flight start/heartbeat for the current session.
        sessionRequestId += 1;

        if (!sessionState.sessionId || !isAuthenticated()) {
            sessionState.sessionId = null;
            sessionState.stationId = null;
            sessionState.isActive = false;
            sessionState.autoRestart = false;

            return;
        }

        const sid = sessionState.sessionId;
        sessionState.sessionId = null;
        sessionState.stationId = null;
        sessionState.isActive = false;
        sessionState.autoRestart = false;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content ?? '';
            await fetch(stopRoute.url(sid), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
        } catch {
            // Ignore stop errors
        }
    }

    return {
        sessionState,
        startSession,
        sendHeartbeat,
        pauseSession,
        stopSession,
    };
}
