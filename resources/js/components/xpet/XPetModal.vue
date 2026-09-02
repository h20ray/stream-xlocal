<script setup lang="ts">
import {
    Sparkles,
    Shirt,
    ShoppingBag,
    Box,
    Trophy,
    Users,
    Coins,
    CheckCircle2,
} from '@lucide/vue';
import { ref } from 'vue';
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

withDefaults(
    defineProps<{
        open?: boolean;
        pet: XPetData;
    }>(),
    {
        open: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'updated'): void;
}>();

const { fetchPetData, claimDailyQuest } = useXPetShared();

const activeMainTab = ref<'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden'>(
    'wardrobe',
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
            class="max-w-4xl overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <!-- Header with Level, Flame Tier & Coins -->
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-10 items-center justify-center rounded-2xl bg-primary/15 text-primary shadow-xs"
                        >
                            <Sparkles class="size-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <DialogTitle
                                    class="text-base font-extrabold text-foreground"
                                >
                                    {{ pet.pet_name }}
                                </DialogTitle>
                                <span
                                    class="rounded-full bg-primary/15 px-2.5 py-0.5 text-[10px] font-extrabold text-primary"
                                >
                                    Lv. {{ pet.level }}
                                </span>
                                <span
                                    class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-500"
                                >
                                    🔥 {{ pet.current_streak }}d
                                </span>
                            </div>
                            <DialogDescription
                                class="text-xs font-semibold text-muted-foreground"
                            >
                                {{ pet.honor_title }}
                            </DialogDescription>
                        </div>
                    </div>

                    <!-- Coin Counter -->
                    <div
                        class="flex items-center gap-2 rounded-2xl border border-border bg-card px-3.5 py-1.5 shadow-xs"
                    >
                        <Coins class="size-4 text-amber-500" />
                        <span class="text-xs font-black text-foreground">{{
                            pet.coins
                        }}</span>
                        <span
                            class="text-[11px] font-semibold text-muted-foreground"
                            >{{ $t('xpet.coins') }}</span
                        >
                    </div>
                </div>

                <!-- Daily Quest Banner (If available) -->
                <div
                    v-if="pet.daily_quest"
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-primary/30 bg-primary/10 px-4 py-2 text-xs"
                >
                    <div
                        class="flex items-center gap-2 font-bold text-foreground"
                    >
                        <Sparkles class="size-3.5 text-primary" />
                        <span>
                            {{
                                $t('xpet.quest.daily_progress', {
                                    progress:
                                        pet.daily_quest.progress_percentage,
                                })
                            }}
                        </span>
                        <span class="font-normal text-muted-foreground">
                            ({{
                                Math.round(
                                    pet.daily_quest.listened_today_seconds / 60,
                                )
                            }}
                            /
                            {{
                                Math.round(pet.daily_quest.target_seconds / 60)
                            }}
                            mins)
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            v-if="
                                pet.daily_quest.is_achieved &&
                                !pet.daily_quest.is_claimed
                            "
                            type="button"
                            size="sm"
                            class="h-7 rounded-xl bg-primary px-3 text-[11px] font-extrabold text-primary-foreground shadow-xs hover:bg-primary/90"
                            :disabled="isClaimingQuest"
                            @click="handleClaimQuest"
                        >
                            {{
                                $t('xpet.quest.claim_reward', {
                                    coins: pet.daily_quest.reward_coins,
                                    exp: pet.daily_quest.reward_exp,
                                })
                            }}
                        </Button>
                        <span
                            v-else-if="pet.daily_quest.is_claimed"
                            class="flex items-center gap-1 text-[11px] font-bold text-emerald-500"
                        >
                            <CheckCircle2 class="size-3.5" />
                            {{ $t('xpet.quest.claimed_today') }}
                        </span>
                    </div>
                </div>
            </DialogHeader>

            <!-- Master Navigation Tabs -->
            <div class="border-b border-border bg-muted/30 px-6 py-2">
                <div class="flex items-center gap-1.5 overflow-x-auto">
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-2xl px-3.5 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'wardrobe'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMainTab = 'wardrobe'"
                    >
                        <Shirt class="size-3.5" />
                        {{ $t('xpet.modal.tab_wardrobe') }}
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-2xl px-3.5 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'gacha'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMainTab = 'gacha'"
                    >
                        <Box class="size-3.5" />
                        {{ $t('xpet.modal.tab_gacha') }}
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-2xl px-3.5 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'shop'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMainTab = 'shop'"
                    >
                        <ShoppingBag class="size-3.5" />
                        {{ $t('xpet.modal.tab_shop') }}
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-2xl px-3.5 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'dex'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMainTab = 'dex'"
                    >
                        <Trophy class="size-3.5" />
                        {{ $t('xpet.modal.tab_dex') }}
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-2xl px-3.5 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === 'garden'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMainTab = 'garden'"
                    >
                        <Users class="size-3.5" />
                        {{ $t('xpet.modal.tab_garden') }}
                    </button>
                </div>
            </div>

            <!-- Tab Panels -->
            <div class="p-6">
                <XPetWardrobe
                    v-if="activeMainTab === 'wardrobe'"
                    :pet="pet"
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
