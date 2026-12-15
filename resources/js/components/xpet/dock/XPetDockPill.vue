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
        class="absolute top-1 z-[35] flex items-center gap-1 rounded-full border border-amber-300/70 bg-gradient-to-r from-amber-500 to-orange-500 px-2.5 py-0.5 text-[10px] font-black text-white shadow-[0_0_14px_rgba(245,158,11,0.45)] motion-safe:animate-bounce"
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
        class="group absolute top-1 z-[35] flex items-center gap-1.5 rounded-full border border-teal-400/35 bg-zinc-950/85 py-0.5 pr-2 pl-1 text-[10px] font-bold text-zinc-100 shadow-[0_4px_14px_rgba(0,0,0,0.45),0_0_12px_rgba(20,184,166,0.18)] backdrop-blur-md transition-all duration-200 hover:scale-105 hover:border-teal-400/60 hover:shadow-[0_4px_18px_rgba(20,184,166,0.3)] active:scale-95"
        @pointerdown.stop
        @click.stop="emit('openHub')"
    >
        <span class="relative flex size-4 items-center justify-center">
            <svg class="size-4 -rotate-90" viewBox="0 0 20 20">
                <circle
                    cx="10"
                    cy="10"
                    :r="RING_RADIUS"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    class="text-white/15"
                />
                <circle
                    cx="10"
                    cy="10"
                    :r="RING_RADIUS"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.4"
                    stroke-linecap="round"
                    class="text-teal-400 transition-all duration-500"
                    :stroke-dasharray="RING_CIRCUMFERENCE"
                    :stroke-dashoffset="ringDashOffset"
                />
            </svg>
            <Sparkles class="absolute size-2 text-teal-300" />
        </span>
        <span class="max-w-[68px] truncate font-extrabold tracking-tight">{{
            petData.pet_name
        }}</span>
        <span
            class="rounded-full bg-teal-400/15 px-1.5 py-px text-[9px] font-black text-teal-300 ring-1 ring-teal-400/30"
        >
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
                class="relative inline-flex size-2 rounded-full bg-amber-400"
            />
        </span>
    </button>
</template>
