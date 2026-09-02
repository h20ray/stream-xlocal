<script setup lang="ts">
import {
    Sparkles,
    Shirt,
    ShoppingBag,
    Box,
    Trophy,
    Users,
    Coins,
    Flame,
    CheckCircle2,
    Gift,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import XPetDex from '@/components/xpet/XPetDex.vue';
import XPetGacha from '@/components/xpet/XPetGacha.vue';
import XPetGarden from '@/components/xpet/XPetGarden.vue';
import XPetShop from '@/components/xpet/XPetShop.vue';
import XPetWardrobe from '@/components/xpet/XPetWardrobe.vue';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        pet: XPetData;
        initialTab?: 'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden';
    }>(),
    {
        open: false,
        initialTab: 'wardrobe',
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'updated'): void;
}>();

const { fetchPetData, claimDailyQuest } = useXPetShared();

const activeMainTab = ref<'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden'>(
    props.initialTab,
);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen && props.initialTab) {
            activeMainTab.value = props.initialTab;
        }
    },
);

watch(
    () => props.initialTab,
    (newTab) => {
        if (newTab) {
            activeMainTab.value = newTab;
        }
    },
);

const isClaimingQuest = ref(false);
const isRefreshing = ref(false);

async function handleRefresh() {
    if (isRefreshing.value) {
        return;
    }

    isRefreshing.value = true;

    try {
        await fetchPetData();
        emit('updated');
    } finally {
        isRefreshing.value = false;
    }
}

async function handleClaimQuest() {
    if (isClaimingQuest.value) {
        return;
    }

    isClaimingQuest.value = true;

    try {
        await claimDailyQuest();
        await handleRefresh();
    } finally {
        isClaimingQuest.value = false;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="flex h-[88dvh] max-h-[760px] w-[95vw] flex-col gap-0 overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:w-[92vw] sm:max-w-4xl md:max-w-5xl lg:max-w-5xl"
        >
            <!-- Compact Gamified HUD Header -->
            <DialogHeader
                class="shrink-0 border-b border-border bg-muted/20 px-4 py-3 pr-12 sm:px-6 sm:py-3.5 sm:pr-14"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2.5"
                >
                    <!-- Pet Info & Level Badges -->
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-primary/15 text-primary shadow-xs"
                        >
                            <Sparkles class="size-4.5" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <DialogTitle
                                    class="truncate text-sm font-extrabold text-foreground sm:text-base"
                                >
                                    {{ pet.pet_name }}
                                </DialogTitle>
                                <span
                                    class="rounded-full bg-primary/15 px-2 py-0.5 text-[10px] font-extrabold text-primary"
                                >
                                    Lv.{{ pet.level }}
                                </span>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-extrabold text-amber-500"
                                >
                                    <Flame class="size-3" />
                                    {{ pet.current_streak }}d
                                </span>
                            </div>
                            <DialogDescription
                                class="truncate text-[11px] font-semibold text-muted-foreground"
                            >
                                {{ pet.honor_title }}
                            </DialogDescription>
                        </div>
                    </div>

                    <!-- Right Stats HUD: Coins + Daily Quest Action -->
                    <div class="flex items-center gap-2">
                        <!-- Daily Quest Pill -->
                        <div
                            v-if="pet.daily_quest"
                            class="flex items-center gap-1.5 rounded-2xl border border-primary/20 bg-primary/10 px-2.5 py-1 text-[11px] font-bold text-foreground"
                        >
                            <Button
                                v-if="
                                    pet.daily_quest.is_achieved &&
                                    !pet.daily_quest.is_claimed
                                "
                                type="button"
                                size="sm"
                                class="h-6 gap-1 rounded-xl bg-primary px-2 text-[10px] font-extrabold text-primary-foreground shadow-xs hover:bg-primary/90"
                                :disabled="isClaimingQuest"
                                @click="handleClaimQuest"
                            >
                                <Gift class="size-3" />
                                <span>+{{ pet.daily_quest.reward_coins }}</span>
                            </Button>
                            <span
                                v-else-if="pet.daily_quest.is_claimed"
                                class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-500"
                            >
                                <CheckCircle2 class="size-3" />
                                {{ $t('xpet.quest.claimed_today') }}
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 text-[10px] font-medium text-muted-foreground"
                            >
                                <Sparkles class="size-3 text-primary" />
                                {{ pet.daily_quest.progress_percentage }}%
                            </span>
                        </div>

                        <!-- Coin Wallet Pill -->
                        <div
                            class="flex items-center gap-1.5 rounded-2xl border border-border bg-card px-2.5 py-1 text-xs shadow-xs"
                        >
                            <Coins class="size-3.5 text-amber-500" />
                            <span class="font-extrabold text-foreground">{{
                                pet.coins
                            }}</span>
                        </div>
                    </div>
                </div>
            </DialogHeader>

            <!-- Responsive Navigation Tabs -->
            <div
                class="shrink-0 border-b border-border bg-muted/30 px-3 py-1.5 sm:px-6"
            >
                <div
                    class="thin-scrolling no-scrollbar flex items-center justify-start gap-1 overflow-x-auto sm:justify-start"
                >
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'wardrobe'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/60 hover:text-foreground'
                        "
                        @click="activeMainTab = 'wardrobe'"
                    >
                        <Shirt class="size-3.5" />
                        <span>{{ $t('xpet.modal.tab_wardrobe') }}</span>
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'gacha'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/60 hover:text-foreground'
                        "
                        @click="activeMainTab = 'gacha'"
                    >
                        <Box class="size-3.5" />
                        <span>{{ $t('xpet.modal.tab_gacha') }}</span>
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'shop'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/60 hover:text-foreground'
                        "
                        @click="activeMainTab = 'shop'"
                    >
                        <ShoppingBag class="size-3.5" />
                        <span>{{ $t('xpet.modal.tab_shop') }}</span>
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'dex'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/60 hover:text-foreground'
                        "
                        @click="activeMainTab = 'dex'"
                    >
                        <Trophy class="size-3.5" />
                        <span>{{ $t('xpet.modal.tab_dex') }}</span>
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'garden'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/60 hover:text-foreground'
                        "
                        @click="activeMainTab = 'garden'"
                    >
                        <Users class="size-3.5" />
                        <span>{{ $t('xpet.modal.tab_garden') }}</span>
                    </button>
                </div>
            </div>

            <!-- Scrollable Content Viewport -->
            <div
                class="thin-scrolling flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain p-4 sm:p-5"
            >
                <XPetWardrobe
                    v-if="activeMainTab === 'wardrobe'"
                    :pet="pet"
                    class="flex-1"
                    @updated="handleRefresh"
                />
                <XPetGacha
                    v-else-if="activeMainTab === 'gacha'"
                    :pet="pet"
                    @updated="handleRefresh"
                />
                <XPetShop
                    v-else-if="activeMainTab === 'shop'"
                    :pet="pet"
                    @updated="handleRefresh"
                />
                <XPetDex
                    v-else-if="activeMainTab === 'dex'"
                    :pet="pet"
                    @updated="handleRefresh"
                />
                <XPetGarden
                    v-else-if="activeMainTab === 'garden'"
                    :current-pet="pet"
                />
            </div>
        </DialogContent>
    </Dialog>
</template>
