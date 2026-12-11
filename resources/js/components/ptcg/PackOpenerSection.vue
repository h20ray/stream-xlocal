<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { BoosterPackData } from '@/components/pokemon/BoosterPack.vue';
import CardDetailModal from '@/components/pokemon/CardDetailModal.vue';
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import PurchasePackDialog from '@/components/pokemon/PurchasePackDialog.vue';
import PackRevealStage from '@/components/ptcg/pack-play/PackRevealStage.vue';
import PackSliceStage from '@/components/ptcg/pack-play/PackSliceStage.vue';
import PackSummaryStage from '@/components/ptcg/pack-play/PackSummaryStage.vue';
import PackShopShowcase from '@/components/ptcg/pack-shop/PackShopShowcase.vue';
import PackShopSidebar from '@/components/ptcg/pack-shop/PackShopSidebar.vue';
import { useClaimDailyCoins } from '@/composables/ptcg/useClaimDailyCoins';
import { toEnergySlug } from '@/lib/ptcg/energy-map';
import { ptcgRoutes } from '@/lib/ptcg/routes';

const { t } = useI18n();

interface ExpansionData {
    id: string;
    name: string;
    release_date: string | null;
    total_cards: number;
    packs: BoosterPackData[];
}

const props = defineProps<{
    expansions: ExpansionData[];
    packCost: number;
    user: {
        id: number;
        name: string;
        coins: number;
        packs_opened: number;
        can_claim_daily: boolean;
        seconds_until_claim: number;
    };
}>();

// All packs flattened
const allPacks = computed(() => {
    return props.expansions.flatMap((e) => e.packs);
});

// Selection & Game State
const selectedExpansionId = ref<string>(props.expansions[0]?.id || 'a1');
const selectedPackId = ref<string>(
    props.expansions[0]?.packs[0]?.id || 'a1-charizard',
);

onMounted(() => {
    if (typeof window === 'undefined') {
        return;
    }

    const params = new URLSearchParams(window.location.search);
    const setParam = params.get('set');
    const packParam = params.get('pack') || params.get('pack_id');

    if (setParam && props.expansions.some((e) => e.id === setParam)) {
        selectedExpansionId.value = setParam;
        const exp = props.expansions.find((e) => e.id === setParam);

        if (exp && exp.packs.length > 0) {
            const matchingPack = packParam
                ? exp.packs.find(
                      (p) =>
                          p.id === packParam ||
                          p.id.toLowerCase().includes(packParam.toLowerCase()),
                  )
                : null;

            if (matchingPack) {
                selectedPackId.value = matchingPack.id;
            } else {
                selectedPackId.value = exp.packs[0].id;
            }
        }
    } else if (packParam) {
        const matchingPack = allPacks.value.find(
            (p) =>
                p.id === packParam ||
                p.id.toLowerCase().includes(packParam.toLowerCase()),
        );

        if (matchingPack) {
            selectedExpansionId.value = matchingPack.expansion_id;
            selectedPackId.value = matchingPack.id;
        }
    }
});

const currentExpansion = computed<ExpansionData | null>(() => {
    return (
        props.expansions.find((e) => e.id === selectedExpansionId.value) ||
        props.expansions[0] ||
        null
    );
});

const currentPacks = computed(() => {
    const exp = props.expansions.find(
        (e) => e.id === selectedExpansionId.value,
    );

    return exp ? exp.packs : [];
});

const currentPack = computed<BoosterPackData | null>(() => {
    return (
        allPacks.value.find((p) => p.id === selectedPackId.value) ||
        allPacks.value[0] ||
        null
    );
});

// Stages: 'select' -> 'slicing' -> 'revealing' -> 'summary'
const stage = ref<'select' | 'slicing' | 'revealing' | 'summary'>('select');

const isOpeningApi = ref(false);
const hasUserSliced = ref(false);
const isPackCut = ref(false);
const wasSkipped = ref(false);
const drawnCards = ref<PokemonCardData[]>([]);
const isGodPack = ref(false);
const remainingCoins = ref(props.user.coins);
const newCardsCount = ref(0);

watch(
    () => props.user.coins,
    (nextCoins) => {
        remainingCoins.value = nextCoins;
    },
);

// Purchase in-flight guard + in-UI error state (no alert())
let purchaseSeq = 0;
let purchaseAbort: AbortController | null = null;
const purchaseError = ref('');

// Daily claim button + countdown. Props.user.seconds_until_claim is a snapshot
const {
    isClaiming,
    claimSuccessMessage,
    claimSucceeded,
    lastClaimAward,
    claimDailyCoins,
} = useClaimDailyCoins();

const dailyClaimed = ref(false);
const TOTAL_CYCLE_SECONDS = 86400; // 24 hours cooldown
const localClaimTimestamp = ref<number | null>(null);

const handleClaimDaily = async (event?: MouseEvent): Promise<void> => {
    await claimDailyCoins(event);

    if (!claimSucceeded.value) {
        return;
    }

    if (dailyClaimed.value) {
        return;
    }

    dailyClaimed.value = true;
    localClaimTimestamp.value = Date.now();
    remainingCoins.value += lastClaimAward.value;
};

const MOUNT_TIME = Date.now();
const now = ref(Date.now());
const secondsUntilClaim = computed(() => {
    // If claimed during this session, count down 24 hours (86400s) from the exact claim moment
    if (dailyClaimed.value && localClaimTimestamp.value !== null) {
        return Math.max(
            0,
            TOTAL_CYCLE_SECONDS -
                Math.floor((now.value - localClaimTimestamp.value) / 1000),
        );
    }

    const initialSeconds = props.user?.seconds_until_claim ?? 0;

    if (initialSeconds <= 0) {
        return 0;
    }

    return Math.max(
        0,
        initialSeconds - Math.floor((now.value - MOUNT_TIME) / 1000),
    );
});

const canClaim = computed(() => {
    if (dailyClaimed.value) {
        return false;
    }

    const hadEligibilityOrCooldown =
        Boolean(props.user?.can_claim_daily) ||
        (props.user?.seconds_until_claim ?? 0) > 0;

    return hadEligibilityOrCooldown && secondsUntilClaim.value === 0;
});

const claimProgressPct = computed(() => {
    const remaining = secondsUntilClaim.value;

    if (remaining <= 0) {
        return 100;
    }

    const elapsed = Math.max(0, TOTAL_CYCLE_SECONDS - remaining);

    return Math.min(
        100,
        Math.max(0, Math.round((elapsed / TOTAL_CYCLE_SECONDS) * 100)),
    );
});

let countdownTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    countdownTimer = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    if (countdownTimer !== null) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }

    purchaseAbort?.abort();
    purchaseAbort = null;
});

// Modal state
const inspectCardData = ref<PokemonCardData | null>(null);
const isInspectModalOpen = ref(false);

// Dynamic Card-Themed Background Hue for God Pack
const activeCardHueShift = ref(0);

const getCardHue = (card?: PokemonCardData | null): number => {
    if (!card) {
        return 0;
    }

    const energySlug = toEnergySlug(card.subtype || card.type);

    switch (energySlug) {
        case 'water':
            return 180; // Aquamarine Cyan & Deep Sea Blue
        case 'fire':
            return 285; // Fiery Crimson & Solar Amber
        case 'grass':
            return 120; // Emerald & Leaf Green
        case 'lightning':
            return 60; // Electric Gold & Thunder Yellow
        case 'psychic':
            return 0; // Cosmic Violet & Purple (Base DarkVeil hue)
        case 'fighting':
            return 315; // Terracotta Rust & Earth Amber
        case 'darkness':
            return 215; // Midnight Indigo & Deep Space Navy
        case 'metal':
            return 150; // Platinum Silver & Ice Steel
        case 'dragon':
            return 75; // Dragon Amber & Gold
        case 'fairy':
            return 340; // Fairy Blossom Pink
        default:
            return 0;
    }
};

const handleCardChange = (
    card: PokemonCardData | null,
    isFlipped?: boolean,
) => {
    if (card && isFlipped) {
        activeCardHueShift.value = getCardHue(card);
    }
};

const openInspectModal = (card: PokemonCardData) => {
    inspectCardData.value = card;
    isInspectModalOpen.value = true;
};

const selectExpansion = (val: unknown) => {
    const expId =
        typeof val === 'string' ? val : props.expansions[0]?.id || 'a1';
    selectedExpansionId.value = expId;
    const exp = props.expansions.find((e) => e.id === expId);

    if (exp && exp.packs.length > 0) {
        selectedPackId.value = exp.packs[0].id;
    }
};

// Purchase Confirmation Dialog State
const isConfirmDialogOpen = ref(false);

const openPurchaseConfirmation = () => {
    isConfirmDialogOpen.value = true;
};

const confirmPurchase = () => {
    isConfirmDialogOpen.value = false;
    handlePackPurchase();
};

// Initiate Pack Purchase & Transition to Slicing Arena
const handlePackPurchase = async () => {
    if (remainingCoins.value < props.packCost || isOpeningApi.value) {
        return;
    }

    // Cancel any stale in-flight purchase so a late response cannot overwrite
    // the state of the most recent request (stale-response race).
    purchaseAbort?.abort();
    const requestId = ++purchaseSeq;
    purchaseError.value = '';

    isOpeningApi.value = true;
    drawnCards.value = [];
    hasUserSliced.value = false;
    isPackCut.value = false;
    wasSkipped.value = false;
    stage.value = 'slicing';

    const controller = new AbortController();
    purchaseAbort = controller;

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';
        const response = await fetch(ptcgRoutes.packsOpen(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ pack_id: selectedPackId.value }),
            signal: controller.signal,
        });

        const data = await response.json().catch(() => null);

        // Ignore responses from superseded requests
        if (requestId !== purchaseSeq) {
            return;
        }

        if (data?.success) {
            drawnCards.value = data.cards;
            isGodPack.value = data.is_god_pack;
            remainingCoins.value = data.remaining_coins;
            newCardsCount.value = data.new_cards_count;
            activeCardHueShift.value = 0; // Neutral dark cosmic veil until user flips a card

            // If user already completed slicing before API response came back, reveal now!
            if (hasUserSliced.value) {
                stage.value = 'revealing';
            }
        } else {
            purchaseError.value =
                data?.message || t('ptcg.pack_shop.purchase_failed');
            stage.value = 'select';
        }
    } catch (e) {
        if (requestId !== purchaseSeq) {
            return; // superseded request — ignore
        }

        if (e instanceof DOMException && e.name === 'AbortError') {
            return; // aborted by a newer purchase — ignore
        }

        console.error(e);
        purchaseError.value = t('ptcg.pack_shop.purchase_failed');
        stage.value = 'select';
    } finally {
        if (purchaseAbort === controller) {
            purchaseAbort = null;
        }

        if (requestId === purchaseSeq) {
            isOpeningApi.value = false;
        }
    }
};

// Handler when user slices through the pack in the Fruit Ninja arena
const handlePackSliced = () => {
    hasUserSliced.value = true;

    // If API response is ready, transition to card reveal
    if (drawnCards.value.length > 0) {
        stage.value = 'revealing';
    }
};

const handleRevealCompleted = (details?: { skipped?: boolean }) => {
    wasSkipped.value = !!details?.skipped;
    stage.value = 'summary';
};

const openAnotherPack = () => {
    if (remainingCoins.value < props.packCost) {
        stage.value = 'select';

        return;
    }

    handlePackPurchase();
};

const changePack = () => {
    stage.value = 'select';
};

const goToBinder = () => {
    router.visit(ptcgRoutes.binder());
};
</script>

<template>
    <div
        class="touch-game-container relative flex h-full min-h-full w-full flex-1 flex-col items-center p-2 sm:p-4 lg:px-6 lg:py-3"
        :class="
            stage === 'select'
                ? 'justify-start'
                : 'justify-center overflow-hidden'
        "
    >
        <!-- Background Radial Glow -->
        <div
            class="pointer-events-none absolute inset-0 -z-10 overflow-hidden rounded-[inherit] bg-[radial-gradient(ellipse_at_center,_var(--tw-gradient-stops))] from-primary/10 via-background to-background"
        ></div>

        <!-- Main Content Area with Smooth Stage Transitions -->
        <div
            class="relative z-10 flex min-h-0 w-full flex-1 flex-col items-center transition-all duration-300"
            :class="
                stage === 'select'
                    ? 'max-w-7xl 2xl:max-w-full'
                    : 'max-w-4xl justify-center'
            "
        >
            <Transition name="stage-fade" mode="out-in">
                <!-- ================= STAGE 1: BOOSTER PACK SHOP SELECTION ================= -->
                <div
                    v-if="stage === 'select' && allPacks.length === 0"
                    key="stage-empty"
                    class="flex flex-1 flex-col items-center justify-center gap-2 px-6 py-16 text-center"
                >
                    <h2 class="text-lg font-semibold">
                        {{ t('ptcg.pack_shop.empty_catalog_title') }}
                    </h2>
                    <p class="max-w-md text-sm text-muted-foreground">
                        {{ t('ptcg.pack_shop.empty_catalog_body') }}
                    </p>
                </div>

                <div
                    v-else-if="stage === 'select'"
                    key="stage-select"
                    class="flex min-h-0 w-full flex-1 flex-col space-y-3 sm:space-y-4 lg:flex-row lg:items-stretch lg:gap-6 lg:space-y-0 xl:gap-8"
                >
                    <PackShopSidebar
                        :expansions="props.expansions"
                        :selected-expansion-id="selectedExpansionId"
                        :selected-pack-id="selectedPackId"
                        :current-expansion="currentExpansion"
                        :current-packs="currentPacks"
                        :current-pack="currentPack"
                        :remaining-coins="remainingCoins"
                        :can-claim="canClaim"
                        :is-claiming="isClaiming"
                        :claim-success-message="claimSuccessMessage"
                        :seconds-until-claim="secondsUntilClaim"
                        :claim-progress-pct="claimProgressPct"
                        @select-expansion="selectExpansion"
                        @select-pack="selectedPackId = $event"
                        @claim-daily="handleClaimDaily"
                    />

                    <PackShopShowcase
                        :current-pack="currentPack"
                        :current-packs="currentPacks"
                        :selected-pack-id="selectedPackId"
                        :is-opening="isOpeningApi"
                        :pack-cost="props.packCost"
                        :remaining-coins="remainingCoins"
                        :purchase-error="purchaseError"
                        @select-pack="selectedPackId = $event"
                        @purchase="openPurchaseConfirmation"
                    />
                </div>

                <!-- ================= STAGE 2: INTERACTIVE SLICE-TO-OPEN ARENA ================= -->
                <div
                    v-else-if="stage === 'slicing'"
                    key="stage-slicing"
                    class="flex w-full max-w-2xl flex-col items-center"
                >
                    <PackSliceStage
                        :pack="currentPack"
                        :cards="drawnCards"
                        :is-pack-cut="isPackCut"
                        :is-god-pack="isGodPack"
                        @slice-start="isPackCut = true"
                        @sliced="handlePackSliced"
                    />
                </div>

                <!-- ================= STAGE 3: 5-CARD 3D FANNED STACK REVEAL ================= -->
                <div
                    v-else-if="stage === 'revealing'"
                    key="stage-revealing"
                    class="flex w-full max-w-4xl flex-col items-center px-2"
                >
                    <PackRevealStage
                        :cards="drawnCards"
                        :is-god-pack="isGodPack"
                        :active-card-hue-shift="activeCardHueShift"
                        @card-change="
                            (payload) =>
                                handleCardChange(
                                    payload.card,
                                    payload.isFlipped,
                                )
                        "
                        @completed="handleRevealCompleted"
                        @inspect="openInspectModal"
                    />
                </div>

                <!-- ================= STAGE 4: PACK SUMMARY CELEBRATION ================= -->
                <div
                    v-else-if="stage === 'summary'"
                    key="stage-summary"
                    class="flex w-full justify-center"
                >
                    <PackSummaryStage
                        :cards="drawnCards"
                        :is-god-pack="isGodPack"
                        :remaining-coins="remainingCoins"
                        :new-cards-count="newCardsCount"
                        :pack-name="currentPack?.name ?? null"
                        :pack-cost="props.packCost"
                        :auto-reveal="wasSkipped"
                        @open-again="openAnotherPack"
                        @change-pack="changePack"
                        @view-binder="goToBinder"
                        @inspect="openInspectModal"
                    />
                </div>
            </Transition>
        </div>

        <!-- Purchase Confirmation Dialog -->
        <PurchasePackDialog
            v-model:open="isConfirmDialogOpen"
            :pack="currentPack"
            :pack-cost="props.packCost"
            :remaining-coins="remainingCoins"
            :is-opening="isOpeningApi"
            @confirm="confirmPurchase"
        />

        <!-- Interactive 3D Card Detail Modal -->
        <CardDetailModal
            :card="inspectCardData"
            :is-open="isInspectModalOpen"
            @close="isInspectModalOpen = false"
        />
    </div>
</template>

<style scoped>
.stage-fade-enter-active,
.stage-fade-leave-active {
    transition:
        opacity 0.18s ease-out,
        transform 0.18s ease-out;
}

.stage-fade-enter-from {
    opacity: 0;
    transform: scale(0.98);
}

.stage-fade-leave-to {
    opacity: 0;
    transform: scale(1.01);
}

.fade-prism-enter-active,
.fade-prism-leave-active {
    transition: opacity 1.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.fade-prism-enter-from,
.fade-prism-leave-to {
    opacity: 0;
}

.fade-rays-enter-active,
.fade-rays-leave-active {
    transition: opacity 0.5s ease-out;
}

.fade-rays-enter-from,
.fade-rays-leave-to {
    opacity: 0;
}
</style>
