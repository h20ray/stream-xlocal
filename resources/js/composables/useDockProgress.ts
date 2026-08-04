import { ref, watch } from 'vue';
import { state } from './useXLocalPlayer';

// Module-level timer
let timer: ReturnType<typeof setInterval> | null = null;
let lastPlayedAt: number | null = null;

const progressPercent = ref(0);
const isVisible = ref(false);

function stopTimer(): void {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}

function startTimer(): void {
    stopTimer();

    const tick = (): void => {
        const playedAt = state.metadata.playedAt;
        const duration = state.metadata.duration;

        if (!playedAt || !duration || duration <= 0) {
            isVisible.value = false;
            stopTimer();

            return;
        }

        if (!state.isPlaying) {
            // Paused — keep current value, don't advance
            return;
        }

        const now = Math.floor(Date.now() / 1000);
        const elapsed = Math.max(0, now - playedAt);
        const percent = Math.min(100, (elapsed / duration) * 100);

        progressPercent.value = percent;

        if (elapsed >= duration) {
            // Track finished — keep showing 100% until next track
            stopTimer();
        }
    };

    tick(); // Immediate first tick
    timer = setInterval(tick, 1000);
}

// Watch for timing data availability
watch(
    () =>
        [
            state.metadata.playedAt,
            state.metadata.duration,
            state.isPlaying,
        ] as const,
    ([playedAt, duration, isPlaying]) => {
        if (playedAt && duration && duration > 0) {
            isVisible.value = true;

            // If playedAt changed (new track), reset and restart
            if (lastPlayedAt !== null && lastPlayedAt !== playedAt) {
                progressPercent.value = 0;
            }

            lastPlayedAt = playedAt;

            if (isPlaying) {
                startTimer();
            } else {
                // Paused — keep timer stopped but stay visible
                stopTimer();
            }
        } else {
            isVisible.value = false;
            progressPercent.value = 0;
            lastPlayedAt = null;
            stopTimer();
        }
    },
    { immediate: true },
);

// Clean up when station changes (station becoming null means stop)
watch(
    () => state.station?.id,
    (newId, oldId) => {
        if (newId !== oldId) {
            stopTimer();
            progressPercent.value = 0;
            isVisible.value = false;
            lastPlayedAt = null;
        }
    },
);

export function useDockProgress() {
    return {
        progressPercent,
        isVisible,
    };
}
