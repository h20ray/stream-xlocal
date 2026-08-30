<script setup lang="ts">
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import CardStackOpener from '@/components/pokemon/CardStackOpener.vue';
import DarkVeil from '@/components/pokemon/DarkVeil.vue';

defineProps<{
    cards: PokemonCardData[];
    isGodPack: boolean;
    activeCardHueShift: number;
}>();

const emit = defineEmits<{
    'card-change': [
        payload: { card: PokemonCardData | null; isFlipped: boolean },
    ];
    completed: [details?: { skipped?: boolean }];
    inspect: [card: PokemonCardData];
}>();
</script>

<template>
    <div class="relative w-full">
        <!-- God Pack Dark Veil WebGL Background (Full Inset Content Area) -->
        <Transition name="fade-prism">
            <div
                v-if="isGodPack"
                class="pointer-events-none absolute inset-0 z-0 overflow-hidden rounded-[inherit] opacity-90"
            >
                <DarkVeil
                    :speed="0.45"
                    :warp-amount="0.5"
                    :noise-intensity="0.0"
                    :scanline-intensity="0.0"
                    :hue-shift="activeCardHueShift"
                    :resolution-scale="1"
                />
            </div>
        </Transition>

        <div
            class="relative z-10 flex w-full max-w-4xl flex-col items-center px-2"
        >
            <CardStackOpener
                :cards="cards"
                :is-god-pack="isGodPack"
                @card-change="(payload) => emit('card-change', payload)"
                @completed="emit('completed', $event)"
                @inspect="emit('inspect', $event)"
            />
        </div>
    </div>
</template>

<style scoped>
.fade-prism-enter-active,
.fade-prism-leave-active {
    transition: opacity 1.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.fade-prism-enter-from,
.fade-prism-leave-to {
    opacity: 0;
}
</style>
