import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useListeningSession } from '../useListeningSession';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            auth: { user: { id: 1, name: 'Test User' } },
        },
    }),
}));

/** Returns a mock Response-shaped object for the given JSON payload + status. */
function jsonResponse(payload: unknown, status = 200): Response {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(payload),
    } as unknown as Response;
}

describe('useListeningSession auto-restart', () => {
    let session: ReturnType<typeof useListeningSession>;
    const fetchMock = vi.fn();

    beforeEach(async () => {
        // Reset shared module-level state before each test.
        session = useListeningSession();
        await session.stopSession();
        await session.pauseSession();

        // A fetch call whose responses are queued per-test.
        fetchMock.mockReset();
        vi.stubGlobal('fetch', fetchMock);

        // CSRF meta tag lookup used by every request.
        vi.spyOn(document, 'querySelector').mockReturnValue({
            content: 'csrf-token',
        } as unknown as Element);
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('restarts the session when a heartbeat 400 is received while actively listening', async () => {
        // First POST startSession succeeds.
        fetchMock
            .mockResolvedValueOnce(
                jsonResponse({
                    success: true,
                    session: { id: 'sess-1', eligible_seconds: 0 },
                }),
            )
            // Heartbeat returns 400 (session expired on server).
            .mockResolvedValueOnce(
                jsonResponse(
                    { success: false, message: 'Session expired' },
                    400,
                ),
            )
            // Restart POST startSession succeeds with a fresh session.
            .mockResolvedValueOnce(
                jsonResponse({
                    success: true,
                    session: { id: 'sess-2', eligible_seconds: 0 },
                }),
            );

        await session.startSession(42);

        expect(session.sessionState.sessionId).toBe('sess-1');
        expect(session.sessionState.isActive).toBe(true);
        expect(session.sessionState.autoRestart).toBe(true);

        await session.sendHeartbeat();

        // The expired session stopped, then a fresh session was started.
        expect(session.sessionState.sessionId).toBe('sess-2');
        expect(session.sessionState.isActive).toBe(true);
        expect(fetchMock.mock.calls[0][0]).toContain('/listening/sessions');
        expect(fetchMock.mock.calls[1][0]).toContain('/heartbeat');
        expect(fetchMock.mock.calls[2][0]).toContain('/listening/sessions');
    });

    it('does NOT restart the session when a heartbeat 400 is received after a pause', async () => {
        fetchMock
            .mockResolvedValueOnce(
                jsonResponse({
                    success: true,
                    session: { id: 'sess-1', eligible_seconds: 0 },
                }),
            )
            .mockResolvedValueOnce(jsonResponse({ success: true }, 200));

        await session.startSession(42);
        await session.pauseSession();

        // After a pause, autoRestart is cleared.
        expect(session.sessionState.autoRestart).toBe(false);
        expect(session.sessionState.isActive).toBe(false);

        // Calling sendHeartbeat directly is a no-op (isActive false).
        await session.sendHeartbeat();

        // Only the initial start and pause requests fired — no restart POST.
        expect(fetchMock).toHaveBeenCalledTimes(2);
    });

    it('clears autoRestart on stopSession', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                success: true,
                session: { id: 'sess-1', eligible_seconds: 0 },
            }),
        );

        await session.startSession(42);
        expect(session.sessionState.autoRestart).toBe(true);

        await session.stopSession();
        expect(session.sessionState.autoRestart).toBe(false);
        expect(session.sessionState.isActive).toBe(false);
        expect(session.sessionState.sessionId).toBeNull();
    });

    it('does not overwrite a newer session with a stale startSession response', async () => {
        // The first startSession resolves after the second one.
        const resolveFirst = vi.fn();
        fetchMock
            .mockImplementationOnce(
                () =>
                    new Promise<Response>((resolve) => {
                        resolveFirst.mockImplementation(() =>
                            resolve(
                                jsonResponse({
                                    success: true,
                                    session: {
                                        id: 'sess-old',
                                        eligible_seconds: 0,
                                    },
                                }),
                            ),
                        );
                    }),
            )
            .mockImplementationOnce(
                () =>
                    new Promise<Response>((resolve) =>
                        resolve(
                            jsonResponse({
                                success: true,
                                session: {
                                    id: 'sess-new',
                                    eligible_seconds: 0,
                                },
                            }),
                        ),
                    ),
            );

        const firstStart = session.startSession(1);
        const secondStart = session.startSession(2);

        // Resolve the second (newer) first, then the first (stale).
        await secondStart;
        await new Promise((resolve) => setTimeout(resolve, 0));
        resolveFirst();
        await firstStart;

        // The stale response must not have overwritten the newer session.
        expect(session.sessionState.sessionId).toBe('sess-new');
        expect(session.sessionState.stationId).toBe(2);
    });
});
