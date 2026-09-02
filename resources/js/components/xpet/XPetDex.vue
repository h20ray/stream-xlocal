<script setup lang="ts">
import { Search, Trophy, Lock } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Input } from '@/components/ui/input';
import CatDexCatDetailDialog from '@/components/xpet/CatDexCatDetailDialog.vue';
import { QUALITY_ORDER } from '@/components/xpet/data/constants';
import { useXPet } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';
import { useXPetData } from '@/composables/xpet/useXPetData';
import type { XPetSkin } from '@/composables/xpet/useXPetData';
import { useXPetGacha } from '@/composables/xpet/useXPetGacha';

const { t } = useI18n();
const props = defineProps<{
    pet: XPetData;
}>();

const emit = defineEmits<{
    (e: 'updated'): void;
}>();

const { updateOutfit, fetchPetData } = useXPet();
const { skins } = useXPetData();
const { sellGacha } = useXPetGacha();

const searchQuery = ref('');
const selectedRarity = ref<string>('all');
const selectedSkin = ref<XPetSkin | null>(null);
const showDetail = ref(false);
const isEquipping = ref(false);
const errorMessage = ref<string | null>(null);

const unlockedSet = computed(
    () => new Set(props.pet.unlocked_skins || ['Cat']),
);
const equippedSkin = computed(() => props.pet.outfits?.skin || 'Cat');
const duplicatesMap = computed(() => props.pet.gacha_duplicates || {});

const totalSkinsCount = computed(() => skins.value.length);
const unlockedCount = computed(() => {
    let count = 0;

    for (const skin of skins.value) {
        if (unlockedSet.value.has(skin.name)) {
            count++;
        }
    }

    return count;
});

const progressPercentage = computed(() => {
    if (totalSkinsCount.value === 0) {
        return 0;
    }

    return Math.round((unlockedCount.value / totalSkinsCount.value) * 100);
});

const filteredSkins = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    const r = selectedRarity.value.toLowerCase();

    return skins.value.filter((s) => {
        if (r !== 'all' && (s.rarity || 'common').toLowerCase() !== r) {
            return false;
        }

        if (q) {
            const matchesName =
                s.displayName?.toLowerCase().includes(q) ||
                s.name.toLowerCase().includes(q);

            if (!matchesName) {
                return false;
            }
        }

        return true;
    });
});

function openDetail(skin: XPetSkin) {
    selectedSkin.value = skin;
    showDetail.value = true;
}

async function handleEquipSkin(skinName: string) {
    errorMessage.value = null;
    isEquipping.value = true;

    try {
        await updateOutfit({
            skin: skinName,
            hat: props.pet.outfits?.hat || null,
            emote: props.pet.outfits?.emote || null,
        });
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.dex.error_equip_failed');
    } finally {
        isEquipping.value = false;
    }
}

async function handleSellDuplicate(payload: {
    rarity: string;
    skinName: string;
}) {
    errorMessage.value = null;

    try {
        await sellGacha(payload.rarity, payload.skinName);
        await fetchPetData();
        emit('updated');
    } catch (e: any) {
        errorMessage.value = e.message || t('xpet.dex.error_sell_failed');
    }
}

function getRarityLabel(tier: string): string {
    return t(`xpet.dex.rarity_${tier}`);
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- Top Stats Banner & Collection Progress Bar -->
        <div
            class="flex flex-col gap-3 rounded-2xl border border-border bg-card/60 p-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex size-9 items-center justify-center rounded-xl bg-primary/15 text-primary"
                    >
                        <Trophy class="size-5" />
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-foreground">
                            {{ $t('xpet.dex.title') }}
                        </h4>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('xpet.dex.subtitle') }}
                        </p>
                    </div>
                </div>

                <!-- Unlocked Counter Badge -->
                <div
                    class="rounded-2xl border border-border bg-muted/40 px-3.5 py-1.5 text-xs font-black text-foreground"
                >
                    {{ unlockedCount }} / {{ totalSkinsCount }}
                    <span class="font-semibold text-muted-foreground"
                        >({{ progressPercentage }}%)</span
                    >
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="h-2 w-full overflow-hidden rounded-full bg-muted/60">
                <div
                    class="h-full rounded-full bg-primary transition-all duration-500"
                    :style="{ width: `${progressPercentage}%` }"
                />
            </div>
        </div>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Search & Filter Controls -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Search Bar -->
            <div class="relative min-w-[200px] flex-1">
                <Search
                    class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    type="text"
                    :placeholder="$t('xpet.dex.search_placeholder')"
                    class="h-9 rounded-2xl pl-9 text-xs"
                />
            </div>

            <!-- Rarity Filter Chips -->
            <div class="flex flex-wrap items-center gap-1">
                <button
                    type="button"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold transition-all"
                    :class="
                        selectedRarity === 'all'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="selectedRarity = 'all'"
                >
                    {{ $t('xpet.dex.filter_all') }}
                </button>
                <button
                    v-for="tier in QUALITY_ORDER"
                    :key="tier"
                    type="button"
                    class="rounded-xl px-2.5 py-1 text-[11px] font-bold capitalize transition-all"
                    :class="
                        selectedRarity === tier
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/40 text-muted-foreground hover:text-foreground'
                    "
                    @click="selectedRarity = tier"
                >
                    {{ getRarityLabel(tier) }}
                </button>
            </div>
        </div>

        <!-- Dex Grid -->
        <div class="max-h-96 overflow-y-auto pr-1">
            <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4 md:grid-cols-6">
                <button
                    v-for="s in filteredSkins"
                    :key="s.name"
                    type="button"
                    class="group relative flex flex-col items-center justify-between rounded-2xl border bg-card/40 p-2.5 text-center transition-all hover:bg-card/80"
                    :class="{
                        'border-primary ring-2 ring-primary/30':
                            equippedSkin === s.name,
                        'border-border/60': equippedSkin !== s.name,
                    }"
                    @click="openDetail(s)"
                >
                    <!-- Duplicate Badge -->
                    <div
                        v-if="duplicatesMap[s.name]"
                        class="py-0.2 absolute -top-1 -right-1 rounded-full bg-amber-500 px-1.5 text-[9px] font-extrabold text-white shadow-xs"
                    >
                        +{{ duplicatesMap[s.name] }}
                    </div>

                    <!-- Silhouette vs Live Avatar -->
                    <div
                        class="relative my-1 flex size-12 items-center justify-center"
                    >
                        <img
                            :src="`/images/xpet/skins/${s.name}/left.png`"
                            class="size-11 object-contain transition-transform group-hover:scale-105"
                            :class="{
                                'opacity-25 brightness-0 invert-50':
                                    !unlockedSet.has(s.name),
                            }"
                            alt=""
                        />
                        <Lock
                            v-if="!unlockedSet.has(s.name)"
                            class="absolute size-3.5 text-muted-foreground opacity-60"
                        />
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
                        {{ unlockedSet.has(s.name) ? s.displayName : '???' }}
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
            @equip="handleEquipSkin"
            @sell="handleSellDuplicate"
        />
    </div>
</template>
