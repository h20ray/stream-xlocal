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
            class="flex h-[90dvh] max-h-[800px] w-[96vw] flex-col gap-0 overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:w-[92vw] sm:max-w-4xl md:max-w-5xl lg:max-w-5xl"
        >
            <XPetModalHeader :pet="pet" />

            <!-- Chunked Daily Listening Milestone Chests Track -->
            <XPetDailyMilestones :pet="pet" @claimed="handleRefresh" />

            <!-- Responsive Game Navigation Tabs -->
            <div
                class="shrink-0 border-b border-border bg-muted/30 px-3 py-1.5 sm:px-6"
            >
                <div
                    role="tablist"
                    class="thin-scrolling no-scrollbar flex items-center justify-start gap-1.5 overflow-x-auto"
                >
                    <button
                        v-for="tab in TABS"
                        :id="`xpet-tab-${tab.id}`"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeMainTab === tab.id"
                        :aria-controls="`xpet-tabpanel-${tab.id}`"
                        class="relative flex cursor-pointer items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            activeMainTab === tab.id
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-card/70 hover:text-foreground'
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
