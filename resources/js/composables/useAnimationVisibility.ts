import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import type { ComputedRef, Ref } from 'vue';

const documentVisible = ref(
    typeof document !== 'undefined'
        ? document.visibilityState !== 'hidden'
        : true,
);

let subscriberCount = 0;

function handleVisibilityChange(): void {
    documentVisible.value = document.visibilityState !== 'hidden';
}

function retainVisibilityListener(): void {
    if (typeof document === 'undefined') {
        return;
    }

    if (subscriberCount === 0) {
        documentVisible.value = document.visibilityState !== 'hidden';
        document.addEventListener('visibilitychange', handleVisibilityChange);
    }

    subscriberCount++;
}

function releaseVisibilityListener(): void {
    if (typeof document === 'undefined' || subscriberCount <= 0) {
        return;
    }

    subscriberCount--;

    if (subscriberCount === 0) {
        document.removeEventListener(
            'visibilitychange',
            handleVisibilityChange,
        );
    }
}

/**
 * Tracks whether an element is currently visible in the viewport AND the
 * browser tab is active. Uses a single ref-counted `visibilitychange` listener
 * across all callers and disconnects its `IntersectionObserver` on unmount so
 * there are zero listener or observer leaks.
 */
export function useAnimationVisibility(targetRef: Ref<HTMLElement | null>): {
    isVisible: ComputedRef<boolean>;
} {
    const isIntersecting = ref(true);
    let observer: IntersectionObserver | null = null;

    function disconnectObserver(): void {
        if (observer) {
            observer.disconnect();
            observer = null;
        }
    }

    function observeTarget(el: HTMLElement | null): void {
        disconnectObserver();

        if (!el || typeof IntersectionObserver === 'undefined') {
            isIntersecting.value = true;

            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                const entry = entries[0];

                if (entry) {
                    isIntersecting.value = entry.isIntersecting;
                }
            },
            {
                rootMargin: '50px',
                threshold: 0,
            },
        );

        observer.observe(el);
    }

    onMounted(() => {
        retainVisibilityListener();
        observeTarget(targetRef.value);
    });

    watch(targetRef, (el) => {
        observeTarget(el);
    });

    onUnmounted(() => {
        disconnectObserver();
        releaseVisibilityListener();
    });

    const isVisible = computed(
        () => isIntersecting.value && documentVisible.value,
    );

    return { isVisible };
}
