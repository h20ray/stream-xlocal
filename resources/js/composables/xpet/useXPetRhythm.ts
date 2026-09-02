import { ref, watch, onBeforeUnmount } from 'vue';
import { DEFAULT_NEUTRAL_BPM } from '@/components/xpet/data/constants';

export interface UseXPetRhythmOptions {
    bpm?: number;
    isPlaying?: () => boolean;
    onStrike?: (side: 'left' | 'right') => void;
}

type Paw = 'left' | 'right';

interface RhythmBeat {
    paw: Paw;
    delayRatio: number;
}

const RHYTHM_PATTERNS: RhythmBeat[][] = [
    // Classic alternate 4-beat
    [
        { paw: 'left', delayRatio: 1.0 },
        { paw: 'right', delayRatio: 1.0 },
        { paw: 'left', delayRatio: 1.0 },
        { paw: 'right', delayRatio: 1.0 },
    ],
    // Double tap swing
    [
        { paw: 'left', delayRatio: 0.5 },
        { paw: 'left', delayRatio: 0.5 },
        { paw: 'right', delayRatio: 1.0 },
        { paw: 'right', delayRatio: 0.5 },
        { paw: 'left', delayRatio: 0.5 },
        { paw: 'right', delayRatio: 1.0 },
    ],
    // Syncopated groove
    [
        { paw: 'left', delayRatio: 0.75 },
        { paw: 'right', delayRatio: 0.25 },
        { paw: 'left', delayRatio: 1.0 },
        { paw: 'right', delayRatio: 0.75 },
        { paw: 'left', delayRatio: 0.25 },
        { paw: 'right', delayRatio: 1.0 },
    ],
    // Mini roll burst
    [
        { paw: 'left', delayRatio: 0.35 },
        { paw: 'right', delayRatio: 0.35 },
        { paw: 'left', delayRatio: 0.35 },
        { paw: 'right', delayRatio: 0.95 },
        { paw: 'left', delayRatio: 1.0 },
    ],
    // Playful shuffle
    [
        { paw: 'right', delayRatio: 0.5 },
        { paw: 'left', delayRatio: 1.0 },
        { paw: 'right', delayRatio: 0.5 },
        { paw: 'left', delayRatio: 1.0 },
    ],
    // Catch-up triplets
    [
        { paw: 'left', delayRatio: 0.4 },
        { paw: 'right', delayRatio: 0.4 },
        { paw: 'left', delayRatio: 0.7 },
        { paw: 'right', delayRatio: 1.0 },
    ],
];

export function useXPetRhythm(options: UseXPetRhythmOptions = {}) {
    const bpm = ref(options.bpm || DEFAULT_NEUTRAL_BPM);
    const isAutoDrumming = ref(false);
    const currentPaw = ref<Paw>('left');

    let rhythmTimer: ReturnType<typeof setTimeout> | null = null;
    let currentPattern: RhythmBeat[] = [];
    let patternIndex = 0;

    function getNextBeat(): RhythmBeat {
        if (!currentPattern.length || patternIndex >= currentPattern.length) {
            const randomIndex = Math.floor(
                Math.random() * RHYTHM_PATTERNS.length,
            );
            currentPattern = RHYTHM_PATTERNS[randomIndex];
            patternIndex = 0;
        }

        const beat = currentPattern[patternIndex];
        patternIndex++;

        return beat;
    }

    function tickRhythm(activeBpm: number) {
        if (!isAutoDrumming.value) {
            return;
        }

        const beat = getNextBeat();
        currentPaw.value = beat.paw;

        if (options.onStrike) {
            options.onStrike(beat.paw);
        }

        const baseBeatMs = (60 / activeBpm) * 1000;
        // Apply pattern delay ratio with a subtle organic jitter (±12ms)
        const jitter = (Math.random() - 0.5) * 24;
        const delayMs = Math.max(
            120,
            Math.round(baseBeatMs * beat.delayRatio + jitter),
        );

        rhythmTimer = setTimeout(() => {
            tickRhythm(activeBpm);
        }, delayMs);
    }

    function startRhythm(customBpm?: number) {
        stopRhythm();
        const activeBpm = customBpm || bpm.value || DEFAULT_NEUTRAL_BPM;

        isAutoDrumming.value = true;
        currentPattern = [];
        patternIndex = 0;

        tickRhythm(activeBpm);
    }

    function stopRhythm() {
        if (rhythmTimer) {
            clearTimeout(rhythmTimer);
            rhythmTimer = null;
        }

        isAutoDrumming.value = false;
    }

    if (options.isPlaying) {
        watch(
            options.isPlaying,
            (playing) => {
                if (playing) {
                    startRhythm();
                } else {
                    stopRhythm();
                }
            },
            { immediate: true },
        );
    }

    onBeforeUnmount(() => {
        stopRhythm();
    });

    return {
        isAutoDrumming,
        currentPaw,
        startRhythm,
        stopRhythm,
    };
}
