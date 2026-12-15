import confetti from 'canvas-confetti';
import { onBeforeUnmount } from 'vue';

export function prefersReducedMotion(): boolean {
    if (typeof window === 'undefined' || !window.matchMedia) {
        return false;
    }

    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function safeConfetti(options: confetti.Options): void {
    if (prefersReducedMotion()) {
        return;
    }

    try {
        void confetti(options);
    } catch {
        // graceful fallback
    }
}

export function useCeremonyTimers() {
    const timers: Array<ReturnType<typeof setTimeout>> = [];
    let rafId: number | null = null;

    function schedule(
        fn: () => void,
        ms: number,
    ): ReturnType<typeof setTimeout> {
        const id = setTimeout(fn, ms);
        timers.push(id);

        return id;
    }

    function scheduleFrame(fn: () => void): void {
        cancelFrame();

        if (typeof requestAnimationFrame !== 'undefined') {
            rafId = requestAnimationFrame(() => {
                rafId = null;
                fn();
            });
        } else {
            fn();
        }
    }

    function cancelFrame(): void {
        if (rafId !== null && typeof cancelAnimationFrame !== 'undefined') {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function clearTimers(): void {
        while (timers.length > 0) {
            const id = timers.pop();

            if (id) {
                clearTimeout(id);
            }
        }

        cancelFrame();
    }

    onBeforeUnmount(() => {
        clearTimers();
    });

    return {
        schedule,
        scheduleFrame,
        cancelFrame,
        clearTimers,
    };
}
