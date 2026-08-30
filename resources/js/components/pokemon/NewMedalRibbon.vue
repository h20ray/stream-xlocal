<script setup lang="ts">
// Bouncing gold medal ribbon for newly acquired cards
</script>

<template>
    <div
        class="z-20 inline-flex animate-bounce items-center gap-1 rounded-full border border-yellow-200 bg-gradient-to-r from-amber-500 via-yellow-400 to-amber-600 px-2.5 py-0.5 text-xs font-black tracking-wider text-amber-950 uppercase shadow-[0_4px_12px_rgba(245,158,11,0.6)] select-none"
    >
        <!-- Gold Medal SVG -->
        <svg
            class="h-3.5 w-3.5 fill-amber-950 text-amber-900"
            viewBox="0 0 24 24"
        >
            <path d="M12 2l2.5 5.5L20 8l-4 4 1 5.5-5-3-5 3 1-5.5-4-4 5.5-.5z" />
        </svg>
        <span>NEW!</span>
    </div>
</template>
