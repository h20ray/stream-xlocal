<script setup lang="ts">
import { Box, Shirt, ShoppingBag, Trophy, Users } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import XPetDailyMilestones from '@/components/xpet/XPetDailyMilestones.vue';
import XPetDex from '@/components/xpet/XPetDex.vue';
import XPetGacha from '@/components/xpet/XPetGacha.vue';
import XPetGarden from '@/components/xpet/XPetGarden.vue';
import XPetModalHeader from '@/components/xpet/XPetModalHeader.vue';
import XPetShop from '@/components/xpet/XPetShop.vue';
import XPetWardrobe from '@/components/xpet/XPetWardrobe.vue';
import { useXPetShared } from '@/composables/xpet/useXPet';
import type { XPetData } from '@/composables/xpet/useXPet';

type HubTab = 'wardrobe' | 'gacha' | 'shop' | 'dex' | 'garden';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        pet: XPetData;
        initialTab?: HubTab;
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

const { fetchPetData } = useXPetShared();

const activeMainTab = ref<HubTab>(props.initialTab);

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

const hasGachaActionable = computed(() => {
    const dupes = props.pet.gacha_duplicates ?? {};
    const hasDuplicates = Object.values(dupes).some((count) => count > 0);
    const cheapestPrice = props.pet.gacha_config?.prices?.common ?? 15;

    return hasDuplicates || (props.pet.coins ?? 0) >= cheapestPrice;
});

const TABS: { id: HubTab; icon: typeof Shirt; labelKey: string }[] = [
    { id: 'wardrobe', icon: Shirt, labelKey: 'xpet.modal.tab_wardrobe' },
    { id: 'gacha', icon: Box, labelKey: 'xpet.modal.tab_gacha' },
    { id: 'shop', icon: ShoppingBag, labelKey: 'xpet.modal.tab_shop' },
    { id: 'dex', icon: Trophy, labelKey: 'xpet.modal.tab_dex' },
    { id: 'garden', icon: Users, labelKey: 'xpet.modal.tab_garden' },
];
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="flex h-[88dvh] max-h-[760px] w-[96vw] flex-col gap-0 overflow-hidden rounded-3xl border border-white/15 bg-card/95 p-0 shadow-[0_24px_80px_rgba(0,0,0,0.65),0_0_40px_rgba(20,184,166,0.08)] backdrop-blur-xl sm:w-[92vw] sm:max-w-4xl md:max-w-5xl lg:max-w-5xl"
        >
            <XPetModalHeader :pet="pet" />

            <!-- Chunked Daily Listening Milestone Chests Track -->
            <XPetDailyMilestones :pet="pet" @claimed="handleRefresh" />

            <!-- Responsive Game Navigation Tabs -->
            <div
                class="shrink-0 border-b border-white/10 bg-muted/25 px-3 py-2 sm:px-6"
            >
                <div
                    role="tablist"
                    class="thin-scrolling no-scrollbar inline-flex max-w-full items-center gap-1 overflow-x-auto rounded-2xl border border-white/10 bg-background/50 p-1"
                >
                    <button
                        v-for="tab in TABS"
                        :id="`xpet-tab-${tab.id}`"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeMainTab === tab.id"
                        :aria-controls="`xpet-tabpanel-${tab.id}`"
                        class="relative flex cursor-pointer items-center gap-1.5 rounded-xl px-3.5 py-1.5 text-xs font-extrabold whitespace-nowrap transition-all duration-200"
                        :class="
                            activeMainTab === tab.id
                                ? 'bg-gradient-to-r from-teal-500/90 to-emerald-500/90 text-white shadow-[0_0_14px_rgba(20,184,166,0.35)] ring-1 ring-teal-300/40'
                                : 'text-muted-foreground hover:bg-white/5 hover:text-foreground'
                        "
                        @click="activeMainTab = tab.id"
                    >
                        <component :is="tab.icon" class="size-3.5" />
                        <span>{{ $t(tab.labelKey) }}</span>
                        <span
                            v-if="
                                tab.id === 'gacha' &&
                                hasGachaActionable &&
                                activeMainTab !== 'gacha'
                            "
                            class="relative flex size-2"
                        >
                            <span
                                class="absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75 motion-safe:animate-ping"
                            />
                            <span
                                class="relative inline-flex size-2 rounded-full bg-amber-500"
                            />
                        </span>
                    </button>
                </div>
            </div>

            <!-- Scrollable Content Viewport -->
            <div
                :id="`xpet-tabpanel-${activeMainTab}`"
                role="tabpanel"
                :aria-labelledby="`xpet-tab-${activeMainTab}`"
                class="thin-scrolling flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain p-4 sm:p-5"
            >
                <XPetWardrobe
                    v-if="activeMainTab === 'wardrobe'"
                    :pet="pet"
                    class="flex-1"
                    @updated="handleRefresh"
                    @go-to-adopt="activeMainTab = 'gacha'"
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
