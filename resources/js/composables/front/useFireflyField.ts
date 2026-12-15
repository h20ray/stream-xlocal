import { onMounted, onUnmounted, watch } from 'vue';
import type { Ref } from 'vue';
import { useAnimationVisibility } from '@/composables/useAnimationVisibility';

const FPS = 30;
/** Sprite aspect (36×30 source). */
const SPRITE_RATIO = 30 / 36;

interface Firefly {
    x: number;
    y: number;
    size: number;
    rise: number;
    sway: number;
    swaySpeed: number;
    blink: number;
    phase: number;
}

/** Deterministic PRNG so the field looks the same on every load. */
function seededRandom(seed: number): () => number {
    let s = seed;

    return () => {
        s = (s + 0x6d2b79f5) | 0;
        let x = Math.imul(s ^ (s >>> 15), 1 | s);
        x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x;

        return ((x ^ (x >>> 14)) >>> 0) / 4294967296;
    };
}

function createField(count: number): Firefly[] {
    const rnd = seededRandom(7);

    return Array.from({ length: count }, () => ({
        x: rnd(),
        y: rnd(),
        size: 10 + rnd() * 16,
        rise: 0.004 + rnd() * 0.01,
        sway: 0.006 + rnd() * 0.014,
        swaySpeed: 0.3 + rnd() * 0.5,
        blink: 0.6 + rnd() * 1.4,
        phase: rnd() * Math.PI * 2,
    }));
}

/**
 * Floating firefly lights drawn on a canvas over the footer scene.
 *
 * Runs at 30 fps only while the canvas is near the viewport and the tab is
 * visible; draws a single still frame for prefers-reduced-motion. Fireflies
 * drift upward through a vertical band of the canvas, sway sideways and
 * blink, fading out at the band edges so wrapping never pops.
 */
export function useFireflyField(
    canvasRef: Ref<HTMLCanvasElement | null>,
    spriteUrl: string,
    count = 28,
): void {
    const { isVisible } = useAnimationVisibility(
        canvasRef as Ref<HTMLElement | null>,
    );

    const field = createField(count);
    /** Vertical band (fractions of canvas height) the fireflies live in. */
    const bandTop = 0.12;
    const bandHeight = 0.8;

    let ctx: CanvasRenderingContext2D | null = null;
    let sprite: HTMLImageElement | null = null;
    let spriteReady = false;
    let resizeObserver: ResizeObserver | null = null;
    let rafId = 0;
    let lastDraw = 0;
    let reduceMotion = false;
    let reduceMotionQuery: MediaQueryList | null = null;
    const startedAt =
        typeof performance !== 'undefined' ? performance.now() : 0;

    function draw(now: number): void {
        const canvas = canvasRef.value;

        if (!ctx || !canvas || !sprite || !spriteReady) {
            return;
        }

        const w = canvas.width;
        const h = canvas.height;
        const t = (now - startedAt) / 1000;

        ctx.clearRect(0, 0, w, h);

        for (const fly of field) {
            // Position within the band: rise slowly, wrap 1 → 0.
            const v = (((fly.y - t * fly.rise) % 1) + 1) % 1;
            const x =
                fly.x + Math.sin(t * fly.swaySpeed + fly.phase) * fly.sway;
            const edgeFade = Math.min(1, v * 6, (1 - v) * 6);
            const glow =
                0.35 + 0.65 * (0.5 + 0.5 * Math.sin(t * fly.blink + fly.phase));
            const size = fly.size * (w / 1200 + 0.4);

            ctx.globalAlpha = edgeFade * glow;
            ctx.drawImage(
                sprite,
                x * w - size / 2,
                (bandTop + v * bandHeight) * h - (size * SPRITE_RATIO) / 2,
                size,
                size * SPRITE_RATIO,
            );
        }

        ctx.globalAlpha = 1;
    }

    function frame(now: number): void {
        rafId = 0;

        if (now - lastDraw >= 1000 / FPS - 1) {
            lastDraw = now;
            draw(now);
        }

        startLoop();
    }

    function startLoop(): void {
        if (!rafId && isVisible.value && !reduceMotion && spriteReady) {
            rafId = requestAnimationFrame(frame);
        }
    }

    function stopLoop(): void {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = 0;
        }
    }

    function resize(): void {
        const canvas = canvasRef.value;

        if (!canvas) {
            return;
        }

        // 1x backing store: soft glows gain nothing visible from 2x DPR.
        canvas.width = Math.max(1, canvas.clientWidth | 0);
        canvas.height = Math.max(1, canvas.clientHeight | 0);
        draw(performance.now());
    }

    /** Follow OS reduced-motion changes mid-session (static frame when on). */
    function handleReduceMotionChange(event: MediaQueryListEvent): void {
        reduceMotion = event.matches;

        if (reduceMotion) {
            stopLoop();
        } else {
            startLoop();
        }
    }

    onMounted(() => {
        const canvas = canvasRef.value;
        ctx = canvas?.getContext('2d') ?? null;

        if (!canvas || !ctx) {
            return;
        }

        reduceMotionQuery =
            window.matchMedia?.('(prefers-reduced-motion: reduce)') ?? null;
        reduceMotion = reduceMotionQuery?.matches ?? false;
        reduceMotionQuery?.addEventListener('change', handleReduceMotionChange);

        sprite = new Image();
        sprite.decoding = 'async';
        sprite.onload = () => {
            spriteReady = true;
            resize();
            startLoop();
        };
        sprite.src = spriteUrl;

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(resize);
            resizeObserver.observe(canvas);
        }
    });

    watch(isVisible, (visible) => {
        if (visible) {
            startLoop();
        } else {
            stopLoop();
        }
    });

    onUnmounted(() => {
        stopLoop();
        reduceMotionQuery?.removeEventListener(
            'change',
            handleReduceMotionChange,
        );
        reduceMotionQuery = null;
        resizeObserver?.disconnect();
        resizeObserver = null;

        if (sprite) {
            sprite.onload = null;
            sprite = null;
        }

        ctx = null;
    });
}
