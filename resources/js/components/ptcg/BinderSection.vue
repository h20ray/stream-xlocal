<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CardDetailModal from '@/components/pokemon/CardDetailModal.vue';
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import BinderActiveFilterBadges from '@/components/ptcg/binder/BinderActiveFilterBadges.vue';
import BinderCardGrid from '@/components/ptcg/binder/BinderCardGrid.vue';
import BinderFilters from '@/components/ptcg/binder/BinderFilters.vue';
import BinderHero from '@/components/ptcg/binder/BinderHero.vue';
import { ptcgRoutes } from '@/lib/ptcg/routes';

const { t } = useI18n();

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

const props = defineProps<{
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

// Active Filter States
const currentSet = ref(props.filters.set || 'all');
const currentRarity = ref(props.filters.rarity || 'all');
const currentType = ref(props.filters.type || 'all');
const currentSubtype = ref(props.filters.subtype || 'all');
const currentOwnership = ref(props.filters.ownership || 'all');
const searchTerm = ref(props.filters.search || '');

// Inspect Modal State
const inspectCard = ref<PokemonCardData | null>(null);
const isInspectOpen = ref(false);

const openInspect = (card: PokemonCardData) => {
    inspectCard.value = card;
    isInspectOpen.value = true;
};

const hasActiveFilters = computed(() => {
    return (
        currentSet.value !== 'all' ||
        currentRarity.value !== 'all' ||
        currentSubtype.value !== 'all' ||
        currentOwnership.value !== 'all' ||
        !!searchTerm.value.trim()
    );
});

const activeExpansionName = computed(() => {
    if (currentSet.value === 'all') {
        return t('ptcg.binder.all_expansions_count', {
            count: props.stats.total_cards,
        });
    }

    const exp = props.expansions.find((e) => e.id === currentSet.value);

    return exp ? exp.name : currentSet.value;
});

const activeRarityLabel = computed(() => {
    const rarityFilters = [
        { value: 'all', label: 'ptcg.binder.all_rarities' },
        { value: 'Crown Rare', label: 'ptcg.binder.rarity_options.crown' },
        { value: '☆☆☆', label: 'ptcg.binder.rarity_options.star3' },
        { value: '☆☆', label: 'ptcg.binder.rarity_options.star2' },
        { value: '☆', label: 'ptcg.binder.rarity_options.star1' },
        { value: '◊◊◊◊', label: 'ptcg.binder.rarity_options.diamond4' },
        { value: '◊◊◊', label: 'ptcg.binder.rarity_options.diamond3' },
        { value: '◊◊', label: 'ptcg.binder.rarity_options.diamond2' },
        { value: '◊', label: 'ptcg.binder.rarity_options.diamond1' },
        { value: 'Promo', label: 'ptcg.binder.rarity_options.promo' },
    ];
    const rf = rarityFilters.find((r) => r.value === currentRarity.value);

    return rf ? t(rf.label) : t('ptcg.binder.all_rarities');
});

const activeTypeLabel = computed(() => {
    const typeFilters = [
        { name: 'all', label: 'ptcg.binder.all_card_types' },
        { name: 'Pokémon', label: 'ptcg.binder.card_type_options.pokemon' },
        { name: 'Trainer', label: 'ptcg.binder.card_type_options.trainer' },
    ];
    const tf = typeFilters.find((f) => f.name === currentType.value);

    return tf ? t(tf.label) : t('ptcg.binder.all_card_types');
});

const activeSubtypeLabel = computed(() => {
    const energyTypes = [
        { name: 'all', label: 'ptcg.binder.all_types' },
        { name: 'Grass', label: 'ptcg.binder.energy_options.grass' },
        { name: 'Fire', label: 'ptcg.binder.energy_options.fire' },
        { name: 'Water', label: 'ptcg.binder.energy_options.water' },
        { name: 'Lightning', label: 'ptcg.binder.energy_options.lightning' },
        { name: 'Psychic', label: 'ptcg.binder.energy_options.psychic' },
        { name: 'Fighting', label: 'ptcg.binder.energy_options.fighting' },
        { name: 'Darkness', label: 'ptcg.binder.energy_options.darkness' },
        { name: 'Metal', label: 'ptcg.binder.energy_options.metal' },
        { name: 'Dragon', label: 'ptcg.binder.energy_options.dragon' },
        { name: 'Colorless', label: 'ptcg.binder.energy_options.colorless' },
    ];
    const et = energyTypes.find((e) => e.name === currentSubtype.value);

    return et ? t(et.label) : t('ptcg.binder.all_types');
});

const applyFilters = () => {
    router.get(
        ptcgRoutes.binder(),
        {
            set: currentSet.value,
            rarity: currentRarity.value,
            type: currentType.value,
            subtype: currentSubtype.value,
            ownership: currentOwnership.value,
            search: searchTerm.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const handleSearch = () => {
    applyFilters();
};

const clearSearch = () => {
    searchTerm.value = '';
    applyFilters();
};

const setOwnership = (val: string) => {
    currentOwnership.value = val;
    applyFilters();
};

const handleSetChange = (val: unknown) => {
    currentSet.value = typeof val === 'string' ? val : 'all';
    applyFilters();
};

const handleRarityChange = (val: unknown) => {
    currentRarity.value = typeof val === 'string' ? val : 'all';
    applyFilters();
};

const handleEnergyChange = (val: unknown) => {
    currentSubtype.value = typeof val === 'string' ? val : 'all';
    applyFilters();
};

const handleTypeChange = (val: unknown) => {
    currentType.value = typeof val === 'string' ? val : 'all';

    if (currentType.value === 'all') {
        currentSubtype.value = 'all';
    }

    applyFilters();
};

const resetFilters = () => {
    currentSet.value = 'all';
    currentRarity.value = 'all';
    currentType.value = 'all';
    currentSubtype.value = 'all';
    currentOwnership.value = 'all';
    searchTerm.value = '';
    applyFilters();
};
</script>

<template>
    <div
        class="touch-game-container mx-auto max-w-7xl space-y-4 p-3 sm:space-y-6 sm:p-4 md:p-6"
    >
        <!-- Modern Shadcn Hero & Stats Card -->
        <BinderHero :stats="props.stats" />

        <!-- Compact & Modern Shadcn Filter Control Bar (Zero Horizontal Scroll Overflow) -->
        <BinderFilters
            :expansions="props.expansions"
            :total-cards="props.stats.total_cards"
            :current-set="currentSet"
            :current-rarity="currentRarity"
            :current-type="currentType"
            :current-subtype="currentSubtype"
            :current-ownership="currentOwnership"
            v-model:search-term="searchTerm"
            :active-expansion-name="activeExpansionName"
            :active-rarity-label="activeRarityLabel"
            :active-type-label="activeTypeLabel"
            :active-subtype-label="activeSubtypeLabel"
            :cards-found="props.cards.total"
            :has-active-filters="hasActiveFilters"
            @set-change="handleSetChange"
            @rarity-change="handleRarityChange"
            @type-change="handleTypeChange"
            @energy-change="handleEnergyChange"
            @ownership-change="setOwnership"
            @search="handleSearch"
            @clear-search="clearSearch"
            @reset-filters="resetFilters"
        />

        <!-- Active Filter Badges (if any) -->
        <BinderActiveFilterBadges
            v-if="hasActiveFilters"
            :current-set="currentSet"
            :current-rarity="currentRarity"
            :current-subtype="currentSubtype"
            :current-ownership="currentOwnership"
            :search-term="searchTerm"
            :active-expansion-name="activeExpansionName"
            @clear-set="handleSetChange('all')"
            @clear-rarity="handleRarityChange('all')"
            @clear-energy="handleEnergyChange('all')"
            @clear-ownership="setOwnership('all')"
            @clear-search="clearSearch"
        />

        <!-- Card Grid / Empty State / Pagination -->
        <BinderCardGrid
            :cards="props.cards"
            @inspect="openInspect"
            @reset-filters="resetFilters"
        />

        <!-- 3D Card Detail Modal -->
        <CardDetailModal
            :card="inspectCard"
            :is-open="isInspectOpen"
            @close="isInspectOpen = false"
        />
    </div>
</template>
