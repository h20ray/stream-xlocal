<script setup lang="ts">
import { Check, Sparkles, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import {
    QUALITY_COLORS,
    QUALITY_ORDER,
} from '@/components/xpet/data/constants';
import type { XPetSkin } from '@/composables/xpet/useXPetData';

const props = defineProps<{
    skins: XPetSkin[];
    modelValue: string;
    equippedSkin: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', skin: string): void;
    (e: 'goToAdopt'): void;
}>();

const searchQuery = ref('');
const filterRarity = ref('all');

const filteredSkins = computed(() => {
    let list = props.skins;

    if (filterRarity.value !== 'all') {
        list = list.filter((s) => s.rarity === filterRarity.value);
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(
            (s) =>
                s.displayName?.toLowerCase().includes(q) ||
                s.name.toLowerCase().includes(q),
        );
    }

    return list;
});
</script>

<template>
    <div class="space-y-4">
        <!-- Search & Rarity Controls -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Search Bar -->
            <div class="relative min-w-[160px] flex-1">
                <Search
                    class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    type="text"
                    :placeholder="$t('xpet.wardrobe.search_skins')"
                    class="h-8.5 rounded-2xl pl-8.5 text-xs"
                />
            </div>

            <!-- Rarity Filter Chips -->
            <div
                class="thin-scrolling flex flex-wrap items-center gap-1 overflow-x-auto"
            >
                <button
                    type="button"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold transition-all"
                    :class="
                        filterRarity === 'all'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="filterRarity = 'all'"
                >
                    {{ $t('xpet.dex.filter_all') }}
                </button>
                <button
                    v-for="r in QUALITY_ORDER"
                    :key="r"
                    type="button"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold capitalize transition-all"
                    :class="
                        filterRarity === r
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="filterRarity = r"
                >
                    {{ $t(`xpet.dex.rarity_${r}`) }}
                </button>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-if="filteredSkins.length === 0"
            class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-border py-12 text-center"
        >
            <Sparkles class="size-8 text-muted-foreground/50" />
            <p class="mt-2 text-xs font-bold text-muted-foreground">
                {{ $t('xpet.wardrobe.empty_skins') }}
            </p>
        </div>

        <!-- Skins Grid -->
        <div
            v-else
            class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4"
        >
            <button
                v-for="s in filteredSkins"
                :key="s.name"
                type="button"
                class="group relative flex flex-col items-center overflow-hidden rounded-2xl border p-2.5 text-center transition-all"
                :class="
                    modelValue === s.name
                        ? 'border-primary bg-primary/10 shadow-xs ring-2 ring-primary'
                        : 'border-border/60 bg-card/40 hover:border-border hover:bg-card/80'
                "
                :style="{
                    borderColor:
                        modelValue === s.name
                            ? undefined
                            : `${QUALITY_COLORS[s.rarity || 'common']}30`,
                }"
                @click="emit('update:modelValue', s.name)"
            >
                <!-- Status Badges -->
                <span
                    v-if="s.name === equippedSkin"
                    class="py-0.2 absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 rounded-md bg-emerald-500/20 px-1 text-[8px] font-black text-emerald-500 shadow-2xs"
                >
                    <Check class="size-2.5" />
                    {{ $t('xpet.wardrobe.equipped_badge') }}
                </span>
                <span
                    v-else-if="modelValue === s.name"
                    class="py-0.2 absolute top-1.5 right-1.5 inline-flex items-center gap-0.5 rounded-md bg-primary/20 px-1 text-[8px] font-black text-primary shadow-2xs"
                >
                    {{ $t('xpet.wardrobe.selected_badge') }}
                </span>

                <!-- Avatar Thumbnail -->
                <div
                    class="relative my-1 flex size-14 items-center justify-center"
                >
                    <img
                        :src="`/images/xpet/skins/${s.name}/left.png`"
                        class="size-12 object-contain transition-transform group-hover:scale-110"
                        alt=""
                        loading="lazy"
                    />
                </div>

                <!-- Display Name -->
                <span
                    class="mt-1 line-clamp-1 text-xs font-extrabold text-foreground"
                >
                    {{ s.displayName || s.name }}
                </span>

                <!-- Rarity Badge -->
                <span
                    class="mt-0.5 text-[9px] font-black tracking-wider uppercase"
                    :style="{
                        color:
                            QUALITY_COLORS[s.rarity || 'common'] || '#0D9488',
                    }"
                >
                    {{ $t(`xpet.dex.rarity_${s.rarity || 'common'}`) }}
                </span>
            </button>

            <!-- Adopt More CTA when collection is small -->
            <button
                v-if="
                    skins.length <= 2 && filterRarity === 'all' && !searchQuery
                "
                type="button"
                class="group flex flex-col items-center justify-center rounded-2xl border border-dashed border-amber-400/35 bg-amber-500/[0.06] p-2.5 text-center transition-all hover:border-amber-400/60 hover:bg-amber-500/10"
                @click="emit('goToAdopt')"
            >
                <div
                    class="my-1 flex size-14 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-400 transition-transform group-hover:scale-110"
                >
                    <Sparkles class="size-6" />
                </div>
                <span class="mt-1 text-xs font-extrabold text-amber-300">
                    {{ $t('xpet.modal.tab_gacha') }}
                </span>
                <span
                    class="mt-0.5 text-[10px] font-semibold text-muted-foreground"
                >
                    +
                </span>
            </button>
        </div>
    </div>
</template>
