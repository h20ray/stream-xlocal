<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import type { XPetData } from '@/composables/xpet/useXPet';

const RING_RADIUS = 8;
const RING_CIRCUMFERENCE = 2 * Math.PI * RING_RADIUS;

const props = defineProps<{
    isAuthenticated: boolean;
    needsHatch: boolean;
    isContextMenuOpen: boolean;
    petData: XPetData | null;
    dailyProgressPercent: number;
    hasPendingNotification: boolean;
}>();

const emit = defineEmits<{
    (e: 'openHatch'): void;
    (e: 'openHub'): void;
}>();

const ringDashOffset = computed(
    () => RING_CIRCUMFERENCE * (1 - props.dailyProgressPercent / 100),
);
</script>

<template>
    <button
        v-if="isAuthenticated && needsHatch && !isContextMenuOpen"
        type="button"
        class="absolute -top-4 z-[35] flex items-center gap-1 rounded-full border border-amber-400/70 bg-amber-500/95 px-2.5 py-0.5 text-[10px] font-black text-white shadow-md motion-safe:animate-bounce"
        @pointerdown.stop
        @click.stop="emit('openHatch')"
    >
        <Sparkles class="size-3" />
        <span>{{ $t('xpet.dock.hatch_egg_pill') }}</span>
    </button>

    <button
        v-else-if="isAuthenticated && petData && !isContextMenuOpen"
        type="button"
        :aria-label="$t('xpet.dock.open_hub_aria')"
        class="absolute -top-4 z-[35] flex items-center gap-1.5 rounded-full border border-primary/35 bg-card/90 py-0.5 pr-2 pl-1 text-[10px] font-bold text-foreground shadow-sm backdrop-blur-md transition-transform duration-200 hover:scale-105 active:scale-95"
        @pointerdown.stop
        @click.stop="emit('openHub')"
    >
        <span class="relative flex size-5 items-center justify-center">
            <svg class="size-5 -rotate-90" viewBox="0 0 20 20">
                <circle
                    cx="10"
                    cy="10"
                    :r="RING_RADIUS"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    class="text-muted-foreground/25"
                />
                <circle
                    cx="10"
                    cy="10"
                    :r="RING_RADIUS"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    class="text-primary transition-all duration-500"
                    :stroke-dasharray="RING_CIRCUMFERENCE"
                    :stroke-dashoffset="ringDashOffset"
                />
            </svg>
            <Sparkles class="absolute size-2.5 text-primary" />
        </span>
        <span class="max-w-[68px] truncate">{{ petData.pet_name }}</span>
        <span class="text-[9px] font-extrabold text-primary">
            {{
                $t('xpet.dock.level_short', {
                    level: petData.level,
                })
            }}
        </span>
        <span
            v-if="hasPendingNotification"
            class="relative -mr-0.5 flex size-2"
        >
            <span
                class="absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-80 motion-safe:animate-ping"
            />
            <span
                class="relative inline-flex size-2 rounded-full bg-amber-500"
            />
        </span>
    </button>
</template>
