import { ref, watch, onBeforeUnmount } from 'vue';
import { DEFAULT_NEUTRAL_BPM } from '@/components/xpet/data/constants';

export interface UseXPetRhythmOptions {
    bpm?: number;
    isPlaying?: () => boolean;
    onStrike?: (side: 'left' | 'right') => void;
}

export function useXPetRhythm(options: UseXPetRhythmOptions = {}) {
    const bpm = ref(options.bpm || DEFAULT_NEUTRAL_BPM);
    const isAutoDrumming = ref(false);
    const currentPaw = ref<'left' | 'right'>('left');

    let rhythmTimer: ReturnType<typeof setInterval> | null = null;

    function startRhythm(customBpm?: number) {
        stopRhythm();
        const activeBpm = customBpm || bpm.value || DEFAULT_NEUTRAL_BPM;
        const intervalMs = Math.round((60 / activeBpm) * 1000);

        isAutoDrumming.value = true;
        rhythmTimer = setInterval(() => {
            currentPaw.value = currentPaw.value === 'left' ? 'right' : 'left';

            if (options.onStrike) {
                options.onStrike(currentPaw.value);
            }
        }, intervalMs);
    }

    function stopRhythm() {
        if (rhythmTimer) {
            clearInterval(rhythmTimer);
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
