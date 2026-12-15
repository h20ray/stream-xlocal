<script setup lang="ts">
import { ref } from 'vue';
import { useFireflyField } from '@/composables/front/useFireflyField';

/**
 * Decorative balcony scene at the bottom of the site footer. The painting's
 * sky and railing gaps are transparent, so the dusk gradient behind it shows
 * through and continues seamlessly from the footer's dark background.
 * A pulsing glow sits behind the lantern and fireflies float on a canvas
 * above it. Purely decorative: hidden from assistive tech.
 */
const canvasRef = ref<HTMLCanvasElement | null>(null);

useFireflyField(canvasRef, '/images/footer/firefly.webp');
</script>

<template>
    <div class="footer-scene relative w-full" aria-hidden="true">
        <div class="footer-scene__glow" />
        <img
            src="/images/footer/footer-xlocal-1920.webp"
            srcset="
                /images/footer/footer-xlocal-960.webp   960w,
                /images/footer/footer-xlocal-1920.webp 1920w
            "
            sizes="100vw"
            width="1920"
            height="980"
            alt=""
            loading="lazy"
            decoding="async"
            class="footer-scene__art relative block h-auto w-full select-none"
            draggable="false"
        />
        <canvas
            ref="canvasRef"
            class="pointer-events-none absolute inset-0 size-full"
        />
    </div>
</template>

<style scoped>
.footer-scene {
    aspect-ratio: 1920 / 980;
    /* Dusk sky behind the transparent parts of the painting. Starts at the
       footer background (#0f1420) so the seam is invisible; warms up toward
       the railing (≈64% down the painting). */
    background: linear-gradient(
        to bottom,
        #0f1420 0%,
        #1c2236 22%,
        #3b3350 42%,
        #9c5f4c 56%,
        #d98f56 66%,
        #efb069 78%,
        #2d3036 92%
    );
}

/* The painting's top edge cuts through pillars and cables: fade it in. */
.footer-scene__art {
    mask-image: linear-gradient(to bottom, transparent 0, #000 12%);
}

/* Breathing glow behind the lantern (centre ≈ 75% / 30% of the painting). */
.footer-scene__glow {
    position: absolute;
    left: 75%;
    top: 30%;
    width: 32%;
    aspect-ratio: 1;
    translate: -50% -50%;
    border-radius: 9999px;
    background: radial-gradient(
        circle,
        rgb(255 176 90 / 0.55) 0%,
        rgb(255 140 60 / 0.2) 40%,
        transparent 70%
    );
    animation: footer-lantern-glow 4.5s ease-in-out infinite;
}

@keyframes footer-lantern-glow {
    0%,
    100% {
        opacity: 0.55;
        scale: 0.94;
    }
    50% {
        opacity: 1;
        scale: 1.04;
    }
}

@media (prefers-reduced-motion: reduce) {
    .footer-scene__glow {
        animation: none;
        opacity: 0.8;
    }
}
</style>
