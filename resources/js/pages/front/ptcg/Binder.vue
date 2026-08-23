<script setup lang="ts">
import type { PokemonCardData } from '@ptcg/components/pokemon/CardHolo.vue';
import BinderSection from '@ptcg/components/ptcg/BinderSection.vue';

interface ExpansionInfo {
    id: string;
    name: string;
    release_date: string | null;
    total_cards: number;
    owned_cards: number;
    completion_pct: number;
}

interface PaginatedCards {
    data: PokemonCardData[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

defineProps<{
    cards: PaginatedCards;
    expansions: ExpansionInfo[];
    filters: {
        set: string;
        rarity: string;
        type: string;
        subtype: string;
        ownership: string;
        search?: string;
    };
    stats: {
        total_cards: number;
        total_owned_unique: number;
        total_copies: number;
        global_completion_pct: number;
        coins: number;
        packs_opened: number;
    };
}>();
</script>

<template>
    <BinderSection
        :cards="cards"
        :expansions="expansions"
        :filters="filters"
        :stats="stats"
    />
</template>
