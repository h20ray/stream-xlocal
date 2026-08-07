<script setup lang="ts">
import { ArrowDown, ArrowUp, Minus, Music, Play } from '@lucide/vue';
import { computed } from 'vue';
import type { ChartTrack } from './types';

const props = defineProps<{
    track: ChartTrack;
    index?: number;
}>();

defineEmits<{
    select: [track: ChartTrack];
}>();

const movement = computed(() => {
    switch (props.track.movement) {
        case 'up':
            return {
                icon: ArrowUp,
                classes: 'text-emerald-600 dark:text-emerald-400',
                label: `+${props.track.movement_delta}`,
                aria: 'front.chart.movement.up',
            };
        case 'down':
            return {
                icon: ArrowDown,
                classes: 'text-rose-600 dark:text-rose-400',
                label: `-${props.track.movement_delta}`,
                aria: 'front.chart.movement.down',
            };
        case 'new':
            return {
                icon: null,
                classes: 'text-primary',
                label: null,
                aria: 'front.chart.movement.new',
            };
        default:
            return {
                icon: Minus,
                classes: 'text-muted-foreground/50',
                label: null,
                aria: 'front.chart.movement.steady',
            };
    }
});
</script>

<template>
    <button
        type="button"
        class="group animate-row-enter flex w-full items-center gap-3 rounded-xl border border-border/50 bg-card/50 p-2.5 text-left transition-colors hover:border-border hover:bg-accent/40 sm:gap-4 sm:p-3"
        :style="{
            animationDelay: `${200 + Math.min(props.index ?? 0, 10) * 35}ms`,
        }"
        @click="$emit('select', track)"
    >
        <!-- Rank -->
        <span
            class="w-6 shrink-0 text-center text-base font-bold text-muted-foreground tabular-nums sm:w-8 sm:text-lg"
        >
            {{ track.rank }}
        </span>

        <!-- Movement indicator (icon + text, never color-alone) -->
        <span
            class="flex w-9 shrink-0 items-center justify-center gap-0.5 text-xs font-semibold tabular-nums"
            :class="movement.classes"
            :aria-label="$t(movement.aria)"
        >
            <template v-if="track.movement === 'new'">
                <span
                    class="rounded bg-primary/10 px-1 py-0.5 text-[9px] font-bold tracking-wide uppercase"
                >
                    {{ $t('front.chart.movement.new_short') }}
                </span>
            </template>
            <template v-else>
                <component :is="movement.icon" class="size-3.5" />
                <span v-if="movement.label">{{ movement.label }}</span>
            </template>
        </span>

        <!-- Artwork -->
        <div
            class="relative size-11 shrink-0 overflow-hidden rounded-md bg-muted sm:size-12"
        >
            <img
                v-if="track.artwork_url"
                :src="track.artwork_url"
                :alt="track.title"
                class="size-full object-cover"
                loading="lazy"
            />
            <div
                v-else
                class="flex size-full items-center justify-center text-muted-foreground"
            >
                <Music class="size-5" />
            </div>
            <!-- Play overlay on hover -->
            <div
                class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover:opacity-100"
            >
                <Play class="size-5 text-white" />
            </div>
        </div>

        <!-- Title / artist -->
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <p class="truncate text-sm font-medium text-foreground">
                    {{ track.title }}
                </p>
                <span
                    v-if="track.genre"
                    class="hidden shrink-0 rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary sm:inline-flex"
                >
                    {{ track.genre }}
                </span>
            </div>
            <p class="truncate text-xs text-muted-foreground">
                {{ track.artist }}
            </p>
        </div>

        <!-- Play count -->
        <div class="shrink-0 text-right">
            <p class="text-sm font-semibold text-foreground tabular-nums">
                {{ track.play_count.toLocaleString() }}
            </p>
            <p
                class="text-[10px] tracking-wider text-muted-foreground uppercase"
            >
                {{ $t('front.chart.plays') }}
            </p>
        </div>
    </button>
</template>

<style scoped>
@keyframes row-enter {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-row-enter {
    animation: row-enter 0.4s cubic-bezier(0.16, 1, 0.3, 1) backwards;
}
</style>
