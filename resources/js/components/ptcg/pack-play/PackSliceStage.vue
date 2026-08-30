<script setup lang="ts">
import type { BoosterPackData } from '@/components/pokemon/BoosterPack.vue';
import BoosterPackSlicer from '@/components/pokemon/BoosterPackSlicer.vue';
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import LightRays from '@/components/pokemon/LightRays.vue';

defineProps<{
    pack: BoosterPackData | undefined;
    cards: PokemonCardData[];
    isPackCut: boolean;
    isGodPack: boolean;
}>();

const emit = defineEmits<{
    'slice-start': [];
    sliced: [];
}>();
</script>

<template>
    <div class="relative w-full">
        <!-- God Pack Slicing Light Rays (Full Inset Content Area) -->
        <Transition name="fade-rays">
            <div
                v-if="isPackCut && isGodPack"
                class="pointer-events-none absolute inset-0 z-0 overflow-hidden rounded-[inherit]"
            >
                <LightRays
                    rays-origin="bottom-center"
                    :origin-x="0.5"
                    :origin-y="0.75"
                    :direction="[0, -1]"
                    rays-color="#fff8db"
                    :rays-speed="1.2"
                    :light-spread="0.75"
                    :ray-length="2.4"
                    :pulsating="true"
                    :fade-distance="1.2"
                    :saturation="1.0"
                    :follow-mouse="true"
                    :mouse-influence="0.12"
                    :noise-amount="0.0"
                    :distortion="0.03"
                    class-name="w-full h-full"
                />
            </div>
        </Transition>

        <div class="relative z-10 flex w-full max-w-2xl flex-col items-center">
            <BoosterPackSlicer
                v-if="pack"
                :pack="pack"
                :cards="cards"
                :is-god-pack="isGodPack"
                @slice-start="emit('slice-start')"
                @sliced="emit('sliced')"
            />
        </div>
    </div>
</template>

<style scoped>
.fade-rays-enter-active,
.fade-rays-leave-active {
    transition: opacity 0.5s ease-out;
}

.fade-rays-enter-from,
.fade-rays-leave-to {
    opacity: 0;
}
</style>
