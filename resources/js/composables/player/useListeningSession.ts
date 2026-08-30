import { usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

type ListeningSessionState = {
    sessionId: string | null;
    stationId: number | null;
    sequence: number;
    isActive: boolean;
    autoRestart: boolean;
    eligibleSeconds: number;
    points: number;
    xp: number;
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
    level: 1,
});

let heartbeatTimer: ReturnType<typeof setInterval> | null = null;
const HEARTBEAT_INTERVAL_MS = 20000; // 20 seconds

/**
 * Generation counter for session lifecycle requests. A `startSession` response
 * that resolves after a newer `startSession`/`pauseSession`/`stopSession` must
 * not overwrite the newer session state (e.g. rapid station switch) — each
 * async continuation only applies if it still owns the latest generation.
 */
let sessionRequestId = 0;

export function useListeningSession() {
    const page = usePage();

    function isAuthenticated(): boolean {
        return Boolean(page.props.auth?.user);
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

            const res = await fetch('/api/v1/listening/sessions', {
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

                // Start heartbeat loop
                heartbeatTimer = setInterval(
                    sendHeartbeat,
                    HEARTBEAT_INTERVAL_MS,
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

            const res = await fetch(
                `/api/v1/listening/sessions/${currentSessionId}/heartbeat`,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ sequence: currentSeq }),
                },
            );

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

                if (data.reward && data.reward.new_level) {
                    sessionState.level = data.reward.new_level;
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
            await fetch(`/api/v1/listening/sessions/${sid}/pause`, {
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
            await fetch(`/api/v1/listening/sessions/${sid}/stop`, {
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
