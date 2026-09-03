import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useClaimDailyCoins } from '../useClaimDailyCoins';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            auth: {
                user: { id: 1, name: 'Ash Ketchum', can_claim_daily: true },
            },
        },
    }),
    router: {
        reload: vi.fn(),
    },
}));

vi.mock('canvas-confetti', () => ({
    default: vi.fn(),
}));

vi.mock('@/lib/i18n', () => ({
    translate: (key: string) => key,
}));

vi.mock('@/lib/ptcg/routes', () => ({
    ptcgRoutes: {
        claimDaily: () => '/ptcg/currency/claim-daily',
    },
}));

describe('useClaimDailyCoins', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        globalThis.fetch = vi.fn();
    });

    it('triggers confetti on button position when daily claim succeeds with element', async () => {
        const confetti = (await import('canvas-confetti')).default;

        (globalThis.fetch as any).mockResolvedValueOnce({
            ok: true,
            json: async () => ({
                success: true,
                coins_awarded: 500,
            }),
        });

        // Mock window dimensions
        Object.defineProperty(window, 'innerWidth', {
            value: 1000,
            configurable: true,
        });
        Object.defineProperty(window, 'innerHeight', {
            value: 1000,
            configurable: true,
        });

        const mockButton = {
            getBoundingClientRect: () => ({
                left: 200,
                top: 400,
                width: 100,
                height: 50,
            }),
        } as unknown as HTMLElement;

        const { claimDailyCoins, claimSucceeded, lastClaimAward } =
            useClaimDailyCoins();

        await claimDailyCoins(mockButton);

        expect(claimSucceeded.value).toBe(true);
        expect(lastClaimAward.value).toBe(500);
        expect(confetti).toHaveBeenCalledWith(
            expect.objectContaining({
                particleCount: 75,
                spread: 65,
                origin: {
                    x: 0.25, // (200 + 50) / 1000
                    y: 0.425, // (400 + 25) / 1000
                },
                zIndex: 99999,
            }),
        );
    });

    it('triggers confetti from MouseEvent currentTarget position', async () => {
        const confetti = (await import('canvas-confetti')).default;

        (globalThis.fetch as any).mockResolvedValueOnce({
            ok: true,
            json: async () => ({
                success: true,
                coins_awarded: 500,
            }),
        });

        Object.defineProperty(window, 'innerWidth', {
            value: 800,
            configurable: true,
        });
        Object.defineProperty(window, 'innerHeight', {
            value: 600,
            configurable: true,
        });

        const mockEvent = {
            currentTarget: {
                getBoundingClientRect: () => ({
                    left: 400,
                    top: 150,
                    width: 80,
                    height: 40,
                }),
            },
        } as unknown as MouseEvent;

        const { claimDailyCoins, claimSucceeded } = useClaimDailyCoins();

        await claimDailyCoins(mockEvent);

        expect(claimSucceeded.value).toBe(true);
        expect(confetti).toHaveBeenCalledWith(
            expect.objectContaining({
                origin: {
                    x: (400 + 40) / 800, // 0.55
                    y: (150 + 20) / 600, // ~0.283
                },
            }),
        );
    });

    it('does not trigger confetti when daily claim fails', async () => {
        const confetti = (await import('canvas-confetti')).default;

        (globalThis.fetch as any).mockResolvedValueOnce({
            ok: false,
            json: async () => ({
                success: false,
                message: 'Already claimed today',
            }),
        });

        const { claimDailyCoins, claimSucceeded } = useClaimDailyCoins();

        await claimDailyCoins();

        expect(claimSucceeded.value).toBe(false);
        expect(confetti).not.toHaveBeenCalled();
    });
});
