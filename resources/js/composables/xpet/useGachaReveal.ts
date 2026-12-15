import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import type { RevealPhase } from '@/components/xpet/CatGachaRevealStage.vue';
import { QUALITY_ORDER } from '@/components/xpet/data/constants';
import { safeConfetti } from '@/composables/xpet/useCeremonyEffects';

const SKIP_STORAGE_KEY = 'xpet_gacha_skip_anim';

export const RARITY_CONFETTI_PRESETS: Record<
    string,
    { count: number; spread: number; colors: string[] }
> = {
    legendary: {
        count: 110,
        spread: 95,
        colors: ['#FFB000', '#FDE047', '#FFFFFF', '#F59E0B'],
    },
    special: {
        count: 110,
        spread: 95,
        colors: ['#8B5CF6', '#FDE047', '#FFFFFF'],
    },
    epic: {
        count: 80,
        spread: 75,
        colors: ['#B939DB', '#E879F9', '#FFFFFF'],
    },
    rare: {
        count: 45,
        spread: 60,
        colors: ['#258ED4', '#60A5FA', '#FFFFFF'],
    },
    uncommon: {
        count: 25,
        spread: 45,
        colors: ['#5ACC3D', '#86EFAC', '#FFFFFF'],
    },
};

export function readSkipAnimationPref(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        return window.localStorage.getItem(SKIP_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

export function writeSkipAnimationPref(skip: boolean): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.setItem(SKIP_STORAGE_KEY, skip ? '1' : '0');
    } catch {
        // ignore storage errors (e.g. private browsing / quota)
    }
}

export function getBestPullIndex(results: RevealSkinData[]): number {
    let bestIdx = 0;
    let bestRank = -1;

    results.forEach((item, idx) => {
        const rank = QUALITY_ORDER.indexOf(
            item.rarity.toLowerCase() as (typeof QUALITY_ORDER)[number],
        );

        if (rank > bestRank) {
            bestRank = rank;
            bestIdx = idx;
        }
    });

    return bestIdx;
}

export function getShakeClass(phase: RevealPhase, bestRarity: string): string {
    if (phase !== 'flash' && phase !== 'fakeout') {
        return '';
    }

    if (bestRarity === 'legendary' || bestRarity === 'special') {
        return 'gacha-shake-legendary';
    }

    if (bestRarity === 'epic') {
        return 'gacha-shake-epic';
    }

    return bestRarity === 'rare' ? 'gacha-shake-rare' : '';
}

export function fireRarityConfetti(
    rarity: string,
    schedule: (fn: () => void, ms: number) => unknown,
): void {
    const preset = RARITY_CONFETTI_PRESETS[rarity];

    if (!preset) {
        return;
    }

    safeConfetti({
        particleCount: preset.count,
        spread: preset.spread,
        origin: { y: 0.56 },
        zIndex: 99999,
        colors: preset.colors,
    });

    if (rarity === 'legendary' || rarity === 'special') {
        schedule(() => {
            safeConfetti({
                particleCount: 65,
                spread: 80,
                origin: { x: 0.25, y: 0.55 },
                zIndex: 99999,
                colors: preset.colors,
            });
            safeConfetti({
                particleCount: 65,
                spread: 80,
                origin: { x: 0.75, y: 0.55 },
                zIndex: 99999,
                colors: preset.colors,
            });
        }, 260);
    }
}
