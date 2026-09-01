import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { PlayerStation } from '../types';
import { usePlaybackErrorFallback } from '../usePlaybackErrorFallback';

function jsonResponse(payload: unknown, status = 200): Response {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(payload),
    } as unknown as Response;
}

const mockFailedStation: PlayerStation = {
    id: 101,
    name: 'Broken Radio FM',
    slug: 'broken-radio-fm',
    country: 'ID',
    streamUrl: 'https://example.com/broken.mp3',
    logoUrl: null,
    coverUrl: null,
    cachedArtworkUrl: null,
    primaryColor: null,
    secondaryColor: null,
    apiBaseUrl: null,
    stationIdentifier: null,
};

describe('usePlaybackErrorFallback', () => {
    let fallback: ReturnType<typeof usePlaybackErrorFallback>;
    const fetchMock = vi.fn();

    beforeEach(() => {
        vi.useFakeTimers();
        fetchMock.mockReset();
        vi.stubGlobal('fetch', fetchMock);

        fallback = usePlaybackErrorFallback();
        fallback.dismiss();
    });

    afterEach(() => {
        fallback.dismiss();
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('opens modal, initializes countdown to 30, and fetches fallback candidates', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [
                    {
                        id: 202,
                        name: 'Priority Radio Hits',
                        slug: 'priority-radio-hits',
                        country: 'ID',
                        stream_url: 'https://example.com/priority.mp3',
                        logo_url: 'https://example.com/logo.png',
                        is_premium: true,
                    },
                ],
            }),
        );

        fallback.triggerErrorFallback(mockFailedStation);

        expect(fallback.isModalOpen.value).toBe(true);
        expect(fallback.countdown.value).toBe(30);
        expect(fallback.failedStation.value?.id).toBe(101);

        // Advance a few seconds
        vi.advanceTimersByTime(3000);
        expect(fallback.countdown.value).toBe(27);
    });

    it('auto-plays fallback station and closes modal when 30s countdown expires', async () => {
        const autoPlayFn = vi.fn();

        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [
                    {
                        id: 202,
                        name: 'Priority Radio Hits',
                        slug: 'priority-radio-hits',
                        country: 'ID',
                        stream_url: 'https://example.com/priority.mp3',
                        logo_url: 'https://example.com/logo.png',
                        is_premium: true,
                    },
                ],
            }),
        );

        fallback.registerAutoPlayHandler(autoPlayFn);
        fallback.triggerErrorFallback(mockFailedStation);

        // Advance countdown full 30 seconds allowing async timer chains to resolve
        await vi.advanceTimersByTimeAsync(30000);

        expect(autoPlayFn).toHaveBeenCalled();
        expect(fallback.isModalOpen.value).toBe(false);
    });

    it('plays verified station immediately when user clicks playVerifiedNow', async () => {
        const playFn = vi.fn();

        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [
                    {
                        id: 202,
                        name: 'Priority Radio Hits',
                        slug: 'priority-radio-hits',
                        country: 'ID',
                        stream_url: 'https://example.com/priority.mp3',
                        logo_url: 'https://example.com/logo.png',
                    },
                ],
            }),
        );

        fallback.triggerErrorFallback(mockFailedStation);
        await Promise.resolve();
        await Promise.resolve();
        await vi.advanceTimersByTimeAsync(100);

        fallback.playVerifiedNow(playFn);

        expect(playFn).toHaveBeenCalled();
        expect(fallback.isModalOpen.value).toBe(false);
    });

    it('dismiss cancels countdown and closes modal', () => {
        fallback.triggerErrorFallback(mockFailedStation);
        expect(fallback.isModalOpen.value).toBe(true);

        fallback.dismiss();

        expect(fallback.isModalOpen.value).toBe(false);
        expect(fallback.failedStation.value).toBeNull();
    });

    it('contactCS opens WhatsApp window with support phone number and dismisses modal', () => {
        const openMock = vi.fn();
        vi.stubGlobal('open', openMock);

        fallback.triggerErrorFallback(mockFailedStation);
        fallback.contactCS();

        expect(openMock).toHaveBeenCalled();
        const url = openMock.mock.calls[0][0];
        expect(url).toContain('https://wa.me/6289615297777');
        expect(fallback.isModalOpen.value).toBe(false);
    });

    it('contactCS uses the admin-configured support number when present', () => {
        const openMock = vi.fn();
        vi.stubGlobal('open', openMock);

        fallback.setWhatsAppNumberForTesting('6281111111111');

        fallback.triggerErrorFallback(mockFailedStation);
        fallback.contactCS();

        expect(openMock).toHaveBeenCalled();
        const url = openMock.mock.calls[0][0];
        expect(url).toContain('https://wa.me/6281111111111');
        expect(fallback.isModalOpen.value).toBe(false);

        fallback.setWhatsAppNumberForTesting(null);
    });

    it('cancels countdown and prevents auto-play when user closes the modal', async () => {
        const autoPlayFn = vi.fn();

        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [
                    {
                        id: 202,
                        name: 'Priority Radio Hits',
                        slug: 'priority-radio-hits',
                        country: 'ID',
                        stream_url: 'https://example.com/priority.mp3',
                        logo_url: 'https://example.com/logo.png',
                    },
                ],
            }),
        );

        fallback.registerAutoPlayHandler(autoPlayFn);
        fallback.triggerErrorFallback(mockFailedStation);
        expect(fallback.isModalOpen.value).toBe(true);

        // User closes modal after 5 seconds
        await vi.advanceTimersByTimeAsync(5000);
        fallback.isModalOpen.value = false;
        await Promise.resolve(); // allow watcher to run

        // Advance remainder of 30 seconds
        await vi.advanceTimersByTimeAsync(30000);

        expect(autoPlayFn).not.toHaveBeenCalled();
        expect(fallback.isModalOpen.value).toBe(false);
    });

    it('cancels countdown and prevents auto-play after contactCS is clicked', async () => {
        const autoPlayFn = vi.fn();
        const openMock = vi.fn();
        vi.stubGlobal('open', openMock);

        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [
                    {
                        id: 202,
                        name: 'Priority Radio Hits',
                        slug: 'priority-radio-hits',
                        country: 'ID',
                        stream_url: 'https://example.com/priority.mp3',
                        logo_url: 'https://example.com/logo.png',
                    },
                ],
            }),
        );

        fallback.registerAutoPlayHandler(autoPlayFn);
        fallback.triggerErrorFallback(mockFailedStation);
        expect(fallback.isModalOpen.value).toBe(true);

        // User clicks contact CS
        fallback.contactCS();
        expect(fallback.isModalOpen.value).toBe(false);

        // Advance 30 seconds
        await vi.advanceTimersByTimeAsync(30000);

        expect(autoPlayFn).not.toHaveBeenCalled();
    });

    it('sets fallbackReason to silence when triggered with silence reason', () => {
        fallback.triggerErrorFallback(mockFailedStation, 'silence');
        expect(fallback.isModalOpen.value).toBe(true);
        expect(fallback.fallbackReason.value).toBe('silence');

        fallback.dismiss();
        fallback.triggerErrorFallback(mockFailedStation, 'error');
        expect(fallback.fallbackReason.value).toBe('error');
    });

    it('never gets stuck at 0s when candidate pool is empty or slow', async () => {
        fetchMock.mockResolvedValueOnce(
            jsonResponse({
                stations: [],
            }),
        );

        fallback.triggerErrorFallback(mockFailedStation);
        expect(fallback.isModalOpen.value).toBe(true);

        await vi.advanceTimersByTimeAsync(30000);

        expect(fallback.isModalOpen.value).toBe(false);
    });
});
