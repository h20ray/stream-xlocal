<script setup lang="ts">
import { Check, HelpCircle, Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Input } from '@/components/ui/input';
import CatDexCatDetailDialog from '@/components/xpet/CatDexCatDetailDialog.vue';
import {
    QUALITY_COLORS,
    QUALITY_ORDER,
} from '@/components/xpet/data/constants';
import CatDexProgressHud from '@/components/xpet/dex/CatDexProgressHud.vue';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';
import type { XPetSkin } from '@/composables/xpet/useXPetData';
import { useXPetGacha } from '@/composables/xpet/useXPetGacha';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { updateOutfit, fetchPetData } = useXPetShared();
const { skins } = useXPetData();
const { sellGacha, isSelling } = useXPetGacha();
const { playEquip, playCoin } = useXPetSfx();

const searchQuery = ref('');
const selectedRarity = ref<string>('all');
const ownedOnly = ref(false);
const selectedSkin = ref<XPetSkin | null>(null);
const showDetail = ref(false);
const isEquipping = ref(false);
const errorMessage = ref<string | null>(null);

const unlockedSet = computed(
    () => new Set(props.pet.unlocked_skins || ['Cat']),
);
const equippedSkin = computed(() => props.pet.outfits?.skin || 'Cat');
const duplicatesMap = computed(() => props.pet.gacha_duplicates || {});

const skinStats = computed(() => {
    const serverStats = props.pet.collection_stats?.skins;

    if (serverStats && serverStats.total > 0) {
        return serverStats;
    }

    const byRarity: Record<string, { owned: number; total: number }> = {};
    let owned = 0;

    for (const skin of skins.value) {
        const r = (skin.rarity || 'common').toLowerCase();
        byRarity[r] ??= { owned: 0, total: 0 };
        byRarity[r].total++;

        if (unlockedSet.value.has(skin.name)) {
            byRarity[r].owned++;
            owned++;
        }
    }

    return { owned, total: skins.value.length, by_rarity: byRarity };
});

const overallPercentage = computed(() => {
    if (typeof props.pet.collection_stats?.overall_percentage === 'number') {
        return Math.round(props.pet.collection_stats.overall_percentage);
    }

    return skinStats.value.total > 0
        ? Math.round((skinStats.value.owned / skinStats.value.total) * 100)
        : 0;
});

const rarityProgressList = computed(() =>
    QUALITY_ORDER.map((tier) => {
        const stat = skinStats.value.by_rarity?.[tier] || {
            owned: 0,
            total: 0,
        };

        return {
            tier,
            owned: stat.owned,
            total: stat.total,
            color: QUALITY_COLORS[tier] || '#0D9488',
            isComplete: stat.total > 0 && stat.owned >= stat.total,
        };
    }).filter((item) => item.total > 0),
);

const dexNumberMap = computed(() => {
    const map: Record<string, string> = {};
    skins.value.forEach((s, index) => {
        map[s.name] = `#${String(index + 1).padStart(3, '0')}`;
    });

    return map;
});

const visibleRarityFilters = computed(() => [
    'all',
    ...rarityProgressList.value.map((item) => item.tier),
]);

const filteredSkins = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const r = selectedRarity.value.toLowerCase();

    return skins.value
        .filter((s) => {
            if (ownedOnly.value && !unlockedSet.value.has(s.name)) {
                return false;
            }

            if (r !== 'all' && (s.rarity || 'common').toLowerCase() !== r) {
                return false;
            }

            if (!q) {
                return true;
            }

            return (
                unlockedSet.value.has(s.name) &&
                (s.displayName?.toLowerCase().includes(q) ||
                    s.name.toLowerCase().includes(q))
            );
        })
        .sort((a, b) => {
            const aOwned = unlockedSet.value.has(a.name) ? 1 : 0;
            const bOwned = unlockedSet.value.has(b.name) ? 1 : 0;

            return bOwned - aOwned;
        });
});

function toggleRarityFilter(tier: string) {
    selectedRarity.value = selectedRarity.value === tier ? 'all' : tier;
}

function openDetail(skin: XPetSkin) {
    selectedSkin.value = skin;
    showDetail.value = true;
}

async function handleEquipSkin(skinName: string) {
    errorMessage.value = null;
    isEquipping.value = true;

    try {
        const ok = await updateOutfit({
            skin: skinName,
            hat: props.pet.outfits?.hat || null,
            emote: props.pet.outfits?.emote || null,
        });

        if (ok) {
            playEquip();
            emit('updated');
        } else {
            errorMessage.value = t('xpet.dex.error_equip_failed');
        }
    } catch (e: unknown) {
        errorMessage.value =
            e instanceof Error ? e.message : t('xpet.dex.error_equip_failed');
    } finally {
        isEquipping.value = false;
    }
}

async function handleSellDuplicate(payload: {
    rarity: string;
    skinName: string;
}) {
    if (isSelling.value) {
        return;
    }

    errorMessage.value = null;

    try {
        const res = await sellGacha(payload.rarity, payload.skinName);

        if (!res.success) {
            errorMessage.value = res.message || t('xpet.dex.error_sell_failed');

            return;
        }

        playCoin();
        await fetchPetData();
        emit('updated');
    } catch (e: unknown) {
        errorMessage.value =
            e instanceof Error ? e.message : t('xpet.dex.error_sell_failed');
    }
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Completion Progress HUD -->
        <CatDexProgressHud
            :overall-percentage="overallPercentage"
            :owned="skinStats.owned"
            :total="skinStats.total"
            :rarity-progress-list="rarityProgressList"
            :selected-rarity="selectedRarity"
            @toggle-rarity="toggleRarityFilter"
        />

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            role="alert"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Search & Filter Controls -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative min-w-[160px] flex-1">
                <Search
                    class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    type="text"
                    :aria-label="$t('xpet.dex.search_placeholder')"
                    :placeholder="$t('xpet.dex.search_placeholder')"
                    class="h-8.5 rounded-2xl pl-8.5 text-xs"
                />
            </div>

            <div class="flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    :aria-pressed="ownedOnly"
                    class="rounded-xl border px-2.5 py-1 text-[11px] font-bold transition-all"
                    :class="
                        ownedOnly
                            ? 'border-teal-400/50 bg-teal-500/20 text-teal-300 shadow-xs'
                            : 'border-white/10 bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="ownedOnly = !ownedOnly"
                >
                    {{ $t('xpet.dex.filter_owned') }}
                </button>
                <button
                    v-for="tier in visibleRarityFilters"
                    :key="tier"
                    type="button"
                    :aria-pressed="selectedRarity === tier"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold capitalize transition-all"
                    :class="
                        selectedRarity === tier
                            ? 'bg-gradient-to-r from-teal-500 to-emerald-500 text-white shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="selectedRarity = tier"
                >
                    {{
                        tier === 'all'
                            ? $t('xpet.dex.filter_all')
                            : $t(`xpet.dex.rarity_${tier}`)
                    }}
                </button>
            </div>
        </div>

        <!-- Dex Grid -->
        <div class="pr-0.5">
            <div
                v-if="filteredSkins.length === 0"
                class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border/70 bg-muted/20 px-4 py-10 text-center"
            >
                <Search class="mb-2 size-6 text-muted-foreground/60" />
                <p class="text-xs font-bold text-muted-foreground">
                    {{ $t('xpet.wardrobe.empty_skins') }}
                </p>
            </div>

            <div
                v-else
                class="grid grid-cols-3 gap-2.5 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8"
            >
                <button
                    v-for="s in filteredSkins"
                    :key="s.name"
                    type="button"
                    class="group relative flex flex-col items-center justify-between overflow-hidden rounded-2xl border p-2.5 text-center transition-all hover:-translate-y-0.5"
                    :class="[
                        equippedSkin === s.name
                            ? 'border-teal-400 bg-teal-500/15 ring-2 ring-teal-400/40'
                            : unlockedSet.has(s.name)
                              ? 'bg-card/75 hover:bg-card'
                              : 'bg-slate-900/75 hover:bg-slate-900/95',
                    ]"
                    :style="{
                        borderColor:
                            equippedSkin === s.name
                                ? undefined
                                : `color-mix(in srgb, ${QUALITY_COLORS[(s.rarity || 'common').toLowerCase()] || '#0D9488'} ${unlockedSet.has(s.name) ? '45%' : '26%'}, transparent)`,
                    }"
                    @click="openDetail(s)"
                >
                    <span
                        class="absolute top-1.5 left-1.5 font-mono text-[8px] font-bold text-muted-foreground/75"
                    >
                        {{ dexNumberMap[s.name] }}
                    </span>
                    <div
                        v-if="duplicatesMap[s.name]"
                        class="absolute top-1 right-1 z-10 rounded-full bg-amber-500 px-1.5 py-0.5 text-[9px] leading-none font-extrabold text-white shadow-xs"
                    >
                        +{{ duplicatesMap[s.name] }}
                    </div>
                    <div
                        v-else-if="equippedSkin === s.name"
                        class="absolute top-1 right-1 z-10 flex size-4 items-center justify-center rounded-full bg-teal-500 text-white shadow-xs"
                    >
                        <Check class="size-2.5" />
                    </div>

                    <!-- Silhouette vs Live Avatar -->
                    <div
                        class="relative mt-2 mb-1 flex size-12 items-center justify-center"
                    >
                        <img
                            :src="`/images/xpet/skins/${s.name}/left.png`"
                            class="size-11 object-contain transition-transform group-hover:scale-110"
                            :style="
                                unlockedSet.has(s.name)
                                    ? undefined
                                    : {
                                          filter: 'brightness(0) invert(1) opacity(0.16)',
                                      }
                            "
                            alt=""
                            loading="lazy"
                        />
                        <div
                            v-if="!unlockedSet.has(s.name)"
                            class="pointer-events-none absolute inset-0 flex items-center justify-center"
                        >
                            <span
                                class="flex size-5 items-center justify-center rounded-full bg-slate-950/75 text-[10px] font-black text-zinc-300 shadow-2xs ring-1 ring-white/10 backdrop-blur-xs"
                            >
                                <HelpCircle class="size-3.5" />
                            </span>
                        </div>
                    </div>

                    <!-- Label -->
                    <span
                        class="line-clamp-1 w-full text-[10px] font-bold"
                        :class="
                            unlockedSet.has(s.name)
                                ? 'text-foreground'
                                : 'text-muted-foreground'
                        "
                    >
                        {{
                            unlockedSet.has(s.name)
                                ? s.displayName
                                : $t('xpet.dex.mystery_name')
                        }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Detail Dialog -->
        <CatDexCatDetailDialog
            v-model:open="showDetail"
            :skin="selectedSkin"
            :is-unlocked="
                selectedSkin ? unlockedSet.has(selectedSkin.name) : false
            "
            :is-equipped="
                selectedSkin ? equippedSkin === selectedSkin.name : false
            "
            :duplicate-count="
                selectedSkin ? duplicatesMap[selectedSkin.name] || 0 : 0
            "
            :refund-amount="
                selectedSkin
                    ? pet.gacha_config?.refunds?.[
                          selectedSkin.rarity?.toLowerCase() || 'common'
                      ] || 10
                    : 10
            "
            :is-equipping="isEquipping"
            :is-selling="isSelling"
            @equip="handleEquipSkin"
            @sell="handleSellDuplicate"
        />
    </div>
</template>
