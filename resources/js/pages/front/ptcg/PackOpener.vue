<script setup lang="ts">
import type { BoosterPackData } from '@ptcg/components/pokemon/BoosterPack.vue';
import PackOpenerSection from '@ptcg/components/ptcg/PackOpenerSection.vue';

interface ExpansionData {
    id: string;
    name: string;
    release_date: string | null;
    total_cards: number;
    packs: BoosterPackData[];
}

defineProps<{
    expansions: ExpansionData[];
    packCost: number;
    user: {
        id: number;
        name: string;
        coins: number;
        packs_opened: number;
        can_claim_daily: boolean;
        seconds_until_claim: number;
    };
}>();
</script>

<template>
    <PackOpenerSection
        :expansions="expansions"
        :pack-cost="packCost"
        :user="user"
    />
</template>
