<script setup lang="ts">
import { Scissors } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import type { BoosterPackData } from '@/components/pokemon/BoosterPack.vue';
import FeaturedCardsCallout from '@/components/pokemon/FeaturedCardsCallout.vue';
import PackCarousel from '@/components/pokemon/PackCarousel.vue';
import PokeCoinIcon from '@/components/pokemon/PokeCoinIcon.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    currentPack: BoosterPackData | undefined;
    currentPacks: BoosterPackData[];
    selectedPackId: string;
    isOpening: boolean;
    packCost: number;
    remainingCoins: number;
    purchaseError: string;
}>();

const emit = defineEmits<{
    'select-pack': [packId: string];
    purchase: [];
}>();

const { t } = useI18n();
</script>

<template>
    <div
        class="flex w-full flex-1 flex-col items-center justify-center space-y-4 py-2"
    >
        <!-- Featured Cards Sneak Peek Callout (Marquee above active pack) -->
        <div class="flex w-full justify-center">
            <FeaturedCardsCallout
                :cards="props.currentPack?.featured_cards || []"
                :visible="true"
            />
        </div>

        <div class="relative w-full max-w-3xl">
            <!-- Ambient Radial Glow -->
            <div
                class="pointer-events-none absolute inset-0 -z-10 rounded-full bg-gradient-to-tr from-amber-500/20 via-yellow-500/10 to-indigo-500/20 opacity-60 blur-3xl transition-opacity duration-500"
            ></div>

            <!-- Multi-Pack 3D Carousel -->
            <PackCarousel
                :packs="currentPacks"
                :selected-pack-id="selectedPackId"
                :is-opening="isOpening"
                @select="emit('select-pack', $event)"
                @buy="emit('purchase')"
            />
        </div>

        <!-- Pack Purchase Action & Price -->
        <div class="flex flex-col items-center space-y-2 pt-2">
            <!-- Big Modern Purchase Button -->
            <Button
                size="lg"
                class="h-12 cursor-pointer gap-2.5 rounded-2xl bg-gradient-to-r from-amber-500 via-yellow-400 to-amber-500 px-8 text-sm font-black tracking-wider text-amber-950 uppercase shadow-[0_0_20px_rgba(245,158,11,0.4)] hover:from-amber-400 hover:to-yellow-300 active:scale-95 sm:text-base"
                :disabled="isOpening || remainingCoins < packCost"
                @click="emit('purchase')"
            >
                <Scissors class="h-4 w-4 text-amber-950 sm:h-5 sm:w-5" />
                <span>{{ t('ptcg.pack_shop.purchase_open') }}</span>
                <div
                    class="flex items-center gap-1 rounded-full bg-amber-950/20 px-2.5 py-0.5 text-xs font-black"
                >
                    <PokeCoinIcon size="xs" />
                    <span>{{ packCost }}</span>
                </div>
            </Button>

            <div class="text-xs font-medium text-muted-foreground">
                <span>{{ t('ptcg.pack_shop.tap_hint') }}</span>
            </div>

            <!-- In-UI purchase error (replaces alert()) -->
            <div
                v-if="purchaseError"
                role="alert"
                class="rounded-lg border border-red-500/40 bg-red-500/10 px-3 py-1.5 text-xs font-semibold text-red-400"
            >
                {{ purchaseError }}
            </div>
        </div>
    </div>
</template>
