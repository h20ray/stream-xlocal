import {
    ref,
    computed,
    onMounted,
    onBeforeUnmount,
    getCurrentInstance,
} from 'vue';

export function useXPetPhysics() {
    const offsetX = ref(0);
    const isDragging = ref(false);
    const isSlimeBouncing = ref(false);

    // Dynamic deformation reactive states
    const currentScaleX = ref(1);
    const currentScaleY = ref(1);
    const currentSkewX = ref(0);

    let startX = 0;
    let initialOffset = 0;
    let isTracking = false;
    let lastX = 0;
    let lastTime = 0;
    let smoothVx = 0;
    let bounceTimer: ReturnType<typeof setTimeout> | null = null;

    const DRAG_THRESHOLD_MOUSE = 4;
    const DRAG_THRESHOLD_TOUCH = 18;
    const STORAGE_KEY = 'xpet_dock_offset_v2';

    if (getCurrentInstance()) {
        onMounted(() => {
            // Clear legacy centered storage offset
            localStorage.removeItem('xpet_dock_offset_x');

            const saved = localStorage.getItem(STORAGE_KEY);

            if (saved !== null && !isNaN(parseFloat(saved))) {
                const val = parseFloat(saved);
                const bounds = getBounds();

                if (val >= bounds.min && val <= bounds.max) {
                    offsetX.value = val;
                } else {
                    offsetX.value = 0;
                }
            }

            window.addEventListener('resize', handleResize, { passive: true });
        });
    }

    function handleResize() {
        const bounds = getBounds();

        if (offsetX.value < bounds.min) {
            offsetX.value = bounds.min;
        } else if (offsetX.value > bounds.max) {
            offsetX.value = bounds.max;
        }
    }

    function getBounds(): { min: number; max: number } {
        if (typeof window === 'undefined') {
            return { min: -260, max: 12 };
        }

        const PET_SIZE = 100;
        const RESTING_RIGHT = 28; // Matches right: 1.75rem in XPetDock.vue
        const PADDING = 12;

        // Strictly constrain dragging inside the active player bar or inset content area
        const container =
            document.querySelector<HTMLElement>('[data-slot="radio-player"]') ||
            document.querySelector<HTMLElement>('[data-slot="sidebar-inset"]');

        if (container) {
            const rect = container.getBoundingClientRect();

            if (rect.width > 0) {
                const maxRight =
                    rect.right - PADDING - window.innerWidth + RESTING_RIGHT;
                const minLeft =
                    rect.left +
                    PADDING -
                    window.innerWidth +
                    RESTING_RIGHT +
                    PET_SIZE;
                const safeMin = Math.min(minLeft, maxRight);
                const safeMax = Math.max(minLeft, maxRight);

                return {
                    min: Math.min(0, Math.round(safeMin)),
                    max: Math.max(0, Math.round(safeMax)),
                };
            }
        }

        const safeWidth = Math.min(window.innerWidth, 480);

        return {
            min: -Math.round(safeWidth - PET_SIZE - RESTING_RIGHT),
            max: 12,
        };
    }

    /**
     * Apply soft rubber-banding resistance when dragged beyond viewport boundaries
     */
    function applyElasticBound(
        rawOffset: number,
        bounds: { min: number; max: number },
    ): number {
        if (rawOffset >= bounds.min && rawOffset <= bounds.max) {
            return rawOffset;
        }

        const elasticLimit = 35;

        if (rawOffset < bounds.min) {
            const over = bounds.min - rawOffset;
            const damped = (over * elasticLimit) / (over + elasticLimit);

            return bounds.min - damped;
        } else {
            const over = rawOffset - bounds.max;
            const damped = (over * elasticLimit) / (over + elasticLimit);

            return bounds.max + damped;
        }
    }

    function onDrag(e: PointerEvent) {
        if (!isTracking) {
            return;
        }

        const now = window.performance.now();
        const dt = Math.max(1, now - lastTime);
        const dx = e.clientX - lastX;

        // Instant velocity in px per 16ms standard frame
        const instantVx = (dx / dt) * 16;
        smoothVx = smoothVx * 0.55 + instantVx * 0.45;

        lastX = e.clientX;
        lastTime = now;

        const totalDelta = e.clientX - startX;
        const threshold =
            e.pointerType === 'mouse'
                ? DRAG_THRESHOLD_MOUSE
                : DRAG_THRESHOLD_TOUCH;

        if (!isDragging.value && Math.abs(totalDelta) >= threshold) {
            isDragging.value = true;
        }

        if (isDragging.value) {
            const bounds = getBounds();
            const rawOffset = initialOffset + totalDelta;
            offsetX.value = applyElasticBound(rawOffset, bounds);

            const speed = Math.abs(smoothVx);

            // Squash & stretch: volume conservation (stretch horizontally, compress vertically)
            const stretchAmount = Math.min(0.35, speed * 0.018);
            const squashAmount = Math.min(0.25, speed * 0.014);

            // Dynamic leaning/skew into movement direction (max +/- 18deg)
            const skewAngle = Math.max(-18, Math.min(18, -smoothVx * 0.75));

            currentScaleX.value = 1.05 + stretchAmount;
            currentScaleY.value = Math.max(0.7, 0.94 - squashAmount);
            currentSkewX.value = skewAngle;
        }
    }

    function endDrag() {
        if (!isTracking) {
            return;
        }

        isTracking = false;
        window.removeEventListener('pointermove', onDrag);
        window.removeEventListener('pointerup', endDrag);
        window.removeEventListener('pointercancel', endDrag);

        const wasActuallyDragged = isDragging.value;
        isDragging.value = false;

        // Snap back inside strict bounds if rubber-banded beyond limits
        const bounds = getBounds();

        if (offsetX.value < bounds.min) {
            offsetX.value = bounds.min;
        } else if (offsetX.value > bounds.max) {
            offsetX.value = bounds.max;
        }

        if (wasActuallyDragged) {
            // Trigger juicy spring rebound wobble on drop
            isSlimeBouncing.value = true;
            currentScaleX.value = 1;
            currentScaleY.value = 1;
            currentSkewX.value = 0;

            if (bounceTimer) {
                clearTimeout(bounceTimer);
            }

            bounceTimer = setTimeout(() => {
                isSlimeBouncing.value = false;
                bounceTimer = null;
            }, 650);

            localStorage.setItem(STORAGE_KEY, offsetX.value.toString());
        } else {
            // Instant reset for simple taps without dragging
            currentScaleX.value = 1;
            currentScaleY.value = 1;
            currentSkewX.value = 0;
            isSlimeBouncing.value = false;
        }
    }

    function startDrag(e: PointerEvent) {
        // Only trigger on primary left-click or touch/pen
        if (e.button !== 0 && e.pointerType === 'mouse') {
            return;
        }

        if (bounceTimer) {
            clearTimeout(bounceTimer);
            bounceTimer = null;
        }

        isTracking = true;
        startX = e.clientX;
        lastX = e.clientX;
        lastTime = window.performance.now();
        initialOffset = offsetX.value;
        smoothVx = 0;
        isSlimeBouncing.value = false;

        // Tactile grab anticipation (subtle squash when picked up)
        currentScaleX.value = 1.05;
        currentScaleY.value = 0.94;
        currentSkewX.value = 0;

        window.addEventListener('pointermove', onDrag, { passive: true });
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
    }

    const slimeTransformStyle = computed(() => {
        if (isSlimeBouncing.value) {
            return {
                transformOrigin: '50% calc(100% * (1 - 59 / 256))',
            };
        }

        if (isDragging.value) {
            return {
                transform: `scale(${currentScaleX.value.toFixed(3)}, ${currentScaleY.value.toFixed(3)}) skewX(${currentSkewX.value.toFixed(2)}deg)`,
                transformOrigin: '50% calc(100% * (1 - 59 / 256))',
                transition: 'transform 0.05s ease-out',
                willChange: 'transform',
            };
        }

        return {};
    });

    function resetPosition() {
        offsetX.value = 0;
        localStorage.removeItem(STORAGE_KEY);
        isSlimeBouncing.value = true;

        if (bounceTimer) {
            clearTimeout(bounceTimer);
        }

        bounceTimer = setTimeout(() => {
            isSlimeBouncing.value = false;
            bounceTimer = null;
        }, 650);
    }

    function cancelDrag() {
        if (isTracking) {
            isTracking = false;
            isDragging.value = false;
            window.removeEventListener('pointermove', onDrag);
            window.removeEventListener('pointerup', endDrag);
            window.removeEventListener('pointercancel', endDrag);
            currentScaleX.value = 1;
            currentScaleY.value = 1;
            currentSkewX.value = 0;
        }
    }

    function cleanup() {
        if (bounceTimer) {
            clearTimeout(bounceTimer);
            bounceTimer = null;
        }

        window.removeEventListener('resize', handleResize);
        cancelDrag();
    }

    if (getCurrentInstance()) {
        onBeforeUnmount(() => {
            cleanup();
        });
    }

    return {
        offsetX,
        isDragging,
        isSlimeBouncing,
        slimeTransformStyle,
        startDrag,
        cancelDrag,
        resetPosition,
        cleanup,
    };
}
