<script setup lang="ts">
import { ArrowUpDown, Crown, EyeOff, Search, Sparkles } from '@lucide/vue';
import { Input } from '@/components/ui/input';

const SHOP_RARITIES = [
    'common',
    'uncommon',
    'rare',
    'epic',
    'legendary',
] as const;

defineProps<{
    activeFilter: 'hats' | 'emotes';
    searchQuery: string;
    selectedRarity: string;
    hideOwned: boolean;
    sortLabel: string;
}>();

const emit = defineEmits<{
    (e: 'update:activeFilter', val: 'hats' | 'emotes'): void;
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:selectedRarity', val: string): void;
    (e: 'toggleHideOwned'): void;
    (e: 'cycleSort'): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div
                role="tablist"
                class="flex items-center gap-1 rounded-2xl border border-border bg-muted/40 p-1"
            >
                <button
                    v-for="tab in ['hats', 'emotes'] as const"
                    :key="tab"
                    type="button"
                    role="tab"
                    :aria-selected="activeFilter === tab"
                    class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
                    :class="
                        activeFilter === tab
                            ? 'bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('update:activeFilter', tab)"
                >
                    <Crown v-if="tab === 'hats'" class="size-3.5" />
                    <Sparkles v-else class="size-3.5" />
                    <span>{{ $t(`xpet.shop.${tab}_tab`) }}</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    :aria-pressed="hideOwned"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-[11px] font-bold transition-all"
                    :class="
                        hideOwned
                            ? 'border-primary/40 bg-primary/15 text-primary'
                            : 'border-border/70 bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('toggleHideOwned')"
                >
                    <EyeOff class="size-3" />
                    <span>{{ $t('xpet.shop.hide_owned') }}</span>
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-border/70 bg-muted/40 px-2.5 py-1.5 text-[11px] font-bold text-muted-foreground transition-all hover:text-foreground"
                    @click="emit('cycleSort')"
                >
                    <ArrowUpDown class="size-3" />
                    <span>{{ sortLabel }}</span>
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative min-w-[160px] flex-1">
                <Search
                    class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    :model-value="searchQuery"
                    type="text"
                    :aria-label="$t('xpet.shop.search_placeholder')"
                    :placeholder="$t('xpet.shop.search_placeholder')"
                    class="h-8.5 rounded-2xl pl-8.5 text-xs"
                    @update:model-value="
                        emit('update:searchQuery', String($event))
                    "
                />
            </div>

            <div
                v-if="activeFilter === 'hats'"
                class="flex flex-wrap items-center gap-1"
            >
                <button
                    v-for="tier in ['all', ...SHOP_RARITIES]"
                    :key="tier"
                    type="button"
                    :aria-pressed="selectedRarity === tier"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold capitalize transition-all"
                    :class="
                        selectedRarity === tier
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('update:selectedRarity', tier)"
                >
                    {{
                        tier === 'all'
                            ? $t('xpet.dex.filter_all')
                            : $t(`xpet.dex.rarity_${tier}`)
                    }}
                </button>
            </div>
        </div>
    </div>
</template>
