import { ref } from 'vue';
import {
    getAudioContext,
    playArpeggio,
    scheduleTone,
} from '@/composables/xpet/sfxEngine';
import type { ArpeggioOptions } from '@/composables/xpet/sfxEngine';

const STORAGE_KEY = 'xpet_sfx_muted';

const PENTATONIC_SCALE = [523.25, 587.33, 659.25, 783.99, 880.0, 1046.5];

function readInitialMute(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        return window.localStorage.getItem(STORAGE_KEY) === 'true';
    } catch {
        return false;
    }
}

const isMuted = ref<boolean>(readInitialMute());

type RevealPreset = [
    notes: number[],
    step: number,
    duration: number,
    finalDuration: number,
    gain: number,
    type: ArpeggioOptions['type'],
];

const GACHA_REVEAL_PRESETS: Record<string, RevealPreset> = {
    legendary: [
        [523.25, 659.25, 783.99, 987.77, 1174.66, 1318.51, 1567.98, 2093.0],
        0.06,
        0.24,
        0.55,
        0.18,
        (i) => (i % 2 === 0 ? 'triangle' : 'sine'),
    ],
    epic: [
        [523.25, 659.25, 783.99, 987.77, 1174.66, 1567.98],
        0.065,
        0.22,
        0.45,
        0.18,
        'triangle',
    ],
    rare: [
        [523.25, 659.25, 783.99, 1046.5],
        0.07,
        0.18,
        0.36,
        0.17,
        'triangle',
    ],
    uncommon: [[587.33, 739.99, 880.0], 0.07, 0.2, 0.2, 0.16, 'sine'],
    common: [[523.25, 659.25], 0.07, 0.12, 0.2, 0.16, 'sine'],
};

export function useXPetSfx() {
    function toggleMute(): boolean {
        isMuted.value = !isMuted.value;

        if (typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(STORAGE_KEY, String(isMuted.value));
            } catch {
                // ignore storage quota errors
            }
        }

        return isMuted.value;
    }

    function playPat(comboStep = 1): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        const idx = Math.max(
            0,
            Math.min(PENTATONIC_SCALE.length - 1, Math.floor(comboStep) - 1),
        );
        const note = PENTATONIC_SCALE[idx];

        scheduleTone(ctx, {
            freq: 62,
            endFreq: 74,
            type: 'sawtooth',
            duration: 0.095,
            gain: 0.09,
            filterFreq: 180,
        });

        scheduleTone(ctx, {
            freq: note,
            endFreq: note * 1.03,
            type: 'triangle',
            startOffset: 0.02,
            duration: 0.16,
            gain: 0.17,
        });
    }

    function playCoin(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        playArpeggio(ctx, [1318.51, 1975.53], {
            step: 0.075,
            duration: 0.09,
            finalDuration: 0.2,
            gain: 0.17,
            type: 'sine',
        });
    }

    function playChestOpen(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        playArpeggio(ctx, [523.25, 659.25, 783.99, 1046.5], {
            step: 0.065,
            duration: 0.16,
            finalDuration: 0.34,
            gain: 0.17,
            type: (i, len) => (i === len - 1 ? 'sine' : 'triangle'),
        });
    }

    function playGachaCharge(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        scheduleTone(ctx, {
            freq: 210,
            endFreq: 680,
            type: 'triangle',
            duration: 0.65,
            gain: 0.14,
            filterFreq: 1100,
        });

        playArpeggio(ctx, [330, 425, 520, 615], {
            step: 0.14,
            duration: 0.11,
            gain: 0.11,
            type: 'sine',
        });
    }

    function playGachaReveal(rarity = 'common'): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        const tier = (rarity ?? 'common').toLowerCase();
        const key = tier === 'special' ? 'legendary' : tier;
        const [notes, step, duration, finalDuration, gain, type] =
            GACHA_REVEAL_PRESETS[key] ?? GACHA_REVEAL_PRESETS.common;

        playArpeggio(ctx, notes, { step, duration, finalDuration, gain, type });
    }

    function playLevelUp(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        playArpeggio(ctx, [261.63, 329.63, 392.0, 523.25, 659.25, 783.99], {
            step: 0.08,
            duration: 0.19,
            finalDuration: 0.42,
            gain: 0.19,
            type: (i) => (i < 4 ? 'triangle' : 'sine'),
        });
    }

    function playEvolution(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        playArpeggio(
            ctx,
            [261.63, 392.0, 523.25, 659.25, 783.99, 1046.5, 1318.51],
            {
                step: 0.075,
                duration: 0.25,
                finalDuration: 0.55,
                finalCount: 2,
                gain: 0.19,
                type: (i) => (i % 2 === 0 ? 'triangle' : 'sine'),
            },
        );
    }

    function playEggCrack(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        scheduleTone(ctx, {
            freq: 760,
            endFreq: 210,
            type: 'triangle',
            duration: 0.085,
            gain: 0.2,
        });
        scheduleTone(ctx, {
            freq: 1180,
            endFreq: 420,
            type: 'sawtooth',
            startOffset: 0.035,
            duration: 0.06,
            gain: 0.12,
            filterFreq: 1800,
        });
    }

    function playEquip(): void {
        const ctx = getAudioContext(isMuted.value);

        if (!ctx) {
            return;
        }

        scheduleTone(ctx, {
            freq: 520,
            endFreq: 860,
            type: 'sine',
            duration: 0.085,
            gain: 0.16,
        });
    }

    return {
        isMuted,
        toggleMute,
        playPat,
        playCoin,
        playChestOpen,
        playGachaCharge,
        playGachaReveal,
        playLevelUp,
        playEvolution,
        playEggCrack,
        playEquip,
    };
}
