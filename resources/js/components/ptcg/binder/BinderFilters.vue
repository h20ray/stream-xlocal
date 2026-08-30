<script setup lang="ts">
import {
    Check,
    Layers,
    Lock,
    RotateCcw,
    Search,
    Sparkles,
    X,
} from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import EnergyIcon from '@/components/pokemon/EnergyIcon.vue';
import RarityBadge from '@/components/pokemon/RarityBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface ExpansionInfo {
    id: string;
    name: string;
    release_date: string | null;
    total_cards: number;
    owned_cards: number;
    completion_pct: number;
}

const props = defineProps<{
    expansions: ExpansionInfo[];
    totalCards: number;
    currentSet: string;
    currentRarity: string;
    currentType: string;
    currentSubtype: string;
    currentOwnership: string;
    searchTerm: string;
    activeExpansionName: string;
    activeRarityLabel: string;
    activeTypeLabel: string;
    activeSubtypeLabel: string;
    cardsFound: number;
    hasActiveFilters: boolean;
}>();

const emit = defineEmits<{
    'set-change': [value: unknown];
    'rarity-change': [value: unknown];
    'type-change': [value: unknown];
    'energy-change': [value: unknown];
    'ownership-change': [value: string];
    search: [];
    'clear-search': [];
    'reset-filters': [];
    'update:searchTerm': [value: string];
}>();

const { t } = useI18n();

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

const typeFilters = [
    { name: 'all', label: 'ptcg.binder.all_card_types' },
    { name: 'Pokémon', label: 'ptcg.binder.card_type_options.pokemon' },
    { name: 'Trainer', label: 'ptcg.binder.card_type_options.trainer' },
];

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
</script>

<template>
    <Card class="border-border/80 bg-card/40 shadow-sm backdrop-blur-md">
        <CardContent class="space-y-3 p-3.5 sm:p-4">
            <!-- Top Filter Row: Expansion Set, Rarity, Card Type, Energy, and Search -->
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                <!-- 1. Expansion Set Combobox / Select -->
                <div class="space-y-1">
                    <label
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ t('ptcg.binder.expansion_set') }}</label
                    >
                    <Select
                        :model-value="props.currentSet"
                        @update:model-value="emit('set-change', $event)"
                    >
                        <SelectTrigger
                            class="h-9 w-full bg-background/90 text-xs font-medium"
                        >
                            <div class="flex items-center gap-2 truncate">
                                <Layers
                                    class="h-3.5 w-3.5 shrink-0 text-muted-foreground"
                                />
                                <SelectValue
                                    :placeholder="
                                        t('ptcg.binder.select_expansion')
                                    "
                                >
                                    {{ props.activeExpansionName }}
                                </SelectValue>
                            </div>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectLabel class="text-[11px]">{{
                                    t('ptcg.binder.expansions')
                                }}</SelectLabel>
                                <SelectItem value="all" class="text-xs">
                                    {{
                                        t('ptcg.binder.all_expansions_count', {
                                            count: props.totalCards,
                                        })
                                    }}
                                </SelectItem>
                                <SelectItem
                                    v-for="exp in props.expansions"
                                    :key="exp.id"
                                    :value="exp.id"
                                    class="text-xs"
                                >
                                    <div
                                        class="flex w-full items-center justify-between gap-3"
                                    >
                                        <span>{{ exp.name }}</span>
                                        <span
                                            class="rounded bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-400"
                                        >
                                            {{ exp.completion_pct }}%
                                        </span>
                                    </div>
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <!-- 2. Rarity Select -->
                <div class="space-y-1">
                    <label
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ t('ptcg.binder.rarity') }}</label
                    >
                    <Select
                        :model-value="props.currentRarity"
                        @update:model-value="emit('rarity-change', $event)"
                    >
                        <SelectTrigger
                            class="h-9 w-full bg-background/90 text-xs font-medium"
                        >
                            <div class="flex items-center gap-2 truncate">
                                <RarityBadge
                                    v-if="props.currentRarity !== 'all'"
                                    :rarity="props.currentRarity"
                                    :only-icon="true"
                                    size="xs"
                                />
                                <Sparkles
                                    v-else
                                    class="h-3.5 w-3.5 shrink-0 text-amber-400"
                                />
                                <SelectValue
                                    :placeholder="t('ptcg.binder.all_rarities')"
                                >
                                    {{ props.activeRarityLabel }}
                                </SelectValue>
                            </div>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectLabel class="text-[11px]">{{
                                    t('ptcg.binder.rarities')
                                }}</SelectLabel>
                                <SelectItem
                                    v-for="rf in rarityFilters"
                                    :key="rf.value"
                                    :value="rf.value"
                                    class="text-xs"
                                >
                                    <div class="flex items-center gap-2">
                                        <RarityBadge
                                            v-if="rf.value !== 'all'"
                                            :rarity="rf.value"
                                            :only-icon="true"
                                            size="xs"
                                        />
                                        <Sparkles
                                            v-else
                                            class="h-3.5 w-3.5 text-amber-400"
                                        />
                                        <span>{{ t(rf.label) }}</span>
                                    </div>
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <!-- 3. Card Type Select -->
                <div class="space-y-1">
                    <label
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ t('ptcg.binder.card_type') }}</label
                    >
                    <Select
                        :model-value="props.currentType"
                        @update:model-value="emit('type-change', $event)"
                    >
                        <SelectTrigger
                            class="h-9 w-full bg-background/90 text-xs font-medium"
                        >
                            <div class="flex items-center gap-2 truncate">
                                <Layers
                                    class="h-3.5 w-3.5 shrink-0 text-muted-foreground"
                                />
                                <SelectValue
                                    :placeholder="
                                        t('ptcg.binder.all_card_types')
                                    "
                                >
                                    {{ props.activeTypeLabel }}
                                </SelectValue>
                            </div>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectLabel class="text-[11px]">{{
                                    t('ptcg.binder.card_types')
                                }}</SelectLabel>
                                <SelectItem
                                    v-for="tf in typeFilters"
                                    :key="tf.name"
                                    :value="tf.name"
                                    class="text-xs"
                                >
                                    {{ t(tf.label) }}
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <!-- 4. Energy Type Select -->
                <div class="space-y-1">
                    <label
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ t('ptcg.binder.energy_subtype') }}</label
                    >
                    <Select
                        :model-value="props.currentSubtype"
                        @update:model-value="emit('energy-change', $event)"
                    >
                        <SelectTrigger
                            class="h-9 w-full bg-background/90 text-xs font-medium"
                        >
                            <div class="flex items-center gap-2 truncate">
                                <EnergyIcon
                                    v-if="props.currentSubtype !== 'all'"
                                    :type="props.currentSubtype"
                                    size="xs"
                                />
                                <SelectValue
                                    :placeholder="t('ptcg.binder.all_types')"
                                >
                                    {{ props.activeSubtypeLabel }}
                                </SelectValue>
                            </div>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectLabel class="text-[11px]">{{
                                    t('ptcg.binder.energy_types')
                                }}</SelectLabel>
                                <SelectItem
                                    v-for="et in energyTypes"
                                    :key="et.name"
                                    :value="et.name"
                                    class="text-xs"
                                >
                                    <div class="flex items-center gap-2">
                                        <EnergyIcon
                                            v-if="et.name !== 'all'"
                                            :type="et.name"
                                            size="xs"
                                        />
                                        <span>{{ t(et.label) }}</span>
                                    </div>
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                <!-- 5. Search Input -->
                <div class="space-y-1">
                    <label
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ t('ptcg.binder.search') }}</label
                    >
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground"
                        />
                        <Input
                            :model-value="props.searchTerm"
                            type="text"
                            :placeholder="t('ptcg.binder.search_placeholder')"
                            class="h-9 bg-background/90 pr-8 pl-8 text-xs"
                            @update:model-value="
                                emit('update:searchTerm', String($event))
                            "
                            @keyup.enter="emit('search')"
                        />
                        <button
                            v-if="props.searchTerm"
                            class="absolute top-2.5 right-2.5 text-muted-foreground hover:text-foreground"
                            @click="emit('clear-search')"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom Filter Row: Ownership Tabs & Reset Button -->
            <div
                class="flex flex-wrap items-center justify-between gap-2.5 border-t border-border/60 pt-1"
            >
                <!-- Ownership Tabs -->
                <div
                    class="flex items-center rounded-lg border border-border/80 bg-background/80 p-0.5 text-xs font-semibold"
                >
                    <button
                        class="rounded-md px-3 py-1 text-xs transition-all"
                        :class="
                            props.currentOwnership === 'all'
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="emit('ownership-change', 'all')"
                    >
                        {{ t('ptcg.binder.all_cards') }}
                    </button>
                    <button
                        class="flex items-center gap-1 rounded-md px-3 py-1 text-xs transition-all"
                        :class="
                            props.currentOwnership === 'owned'
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="emit('ownership-change', 'owned')"
                    >
                        <Check class="h-3 w-3" />
                        <span>{{ t('ptcg.binder.owned') }}</span>
                    </button>
                    <button
                        class="flex items-center gap-1 rounded-md px-3 py-1 text-xs transition-all"
                        :class="
                            props.currentOwnership === 'unowned'
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="emit('ownership-change', 'unowned')"
                    >
                        <Lock class="h-3 w-3" />
                        <span>{{ t('ptcg.binder.missing') }}</span>
                    </button>
                </div>

                <!-- Active Filter Summary & Clear -->
                <div class="flex items-center gap-2">
                    <span class="text-xs font-medium text-muted-foreground">
                        {{
                            t('ptcg.binder.cards_found', {
                                count: props.cardsFound,
                            })
                        }}
                    </span>

                    <Button
                        v-if="props.hasActiveFilters"
                        variant="ghost"
                        size="sm"
                        class="h-7 gap-1 px-2 text-xs font-semibold text-amber-400 hover:bg-amber-500/10 hover:text-amber-300"
                        @click="emit('reset-filters')"
                    >
                        <RotateCcw class="h-3 w-3" />
                        <span>{{ t('ptcg.binder.reset_filters') }}</span>
                    </Button>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
