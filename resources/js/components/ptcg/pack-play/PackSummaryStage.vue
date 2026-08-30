<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import PackCelebrationSummary from '@/components/pokemon/PackCelebrationSummary.vue';

defineProps<{
    cards: PokemonCardData[];
    isGodPack: boolean;
    remainingCoins: number;
    newCardsCount: number;
    packName: string | null;
    packCost: number;
    autoReveal: boolean;
}>();

const emit = defineEmits<{
    openAgain: [];
    changePack: [];
    viewBinder: [];
    inspect: [card: PokemonCardData];
}>();

const { t } = useI18n();
</script>

<template>
    <div class="flex w-full justify-center">
        <PackCelebrationSummary
            :cards="cards"
            :is-god-pack="isGodPack"
            :remaining-coins="remainingCoins"
            :new-cards-count="newCardsCount"
            :pack-name="packName || t('ptcg.summary.booster_pack_name')"
            :pack-cost="packCost"
            :auto-reveal="autoReveal"
            @open-again="emit('openAgain')"
            @change-pack="emit('changePack')"
            @view-binder="emit('viewBinder')"
            @inspect="emit('inspect', $event)"
        />
    </div>
</template>
