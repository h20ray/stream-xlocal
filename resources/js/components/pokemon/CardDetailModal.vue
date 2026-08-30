<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { cardPackShopHref, cardPackSourceLabel } from '@/lib/ptcg/pack';
import type { PokemonCardData } from './CardHolo.vue';
import CardHolo from './CardHolo.vue';
import EnergyIcon from './EnergyIcon.vue';
import FormattedCardText from './FormattedCardText.vue';
import RarityBadge from './RarityBadge.vue';

const { t } = useI18n();

const props = defineProps<{
    card: PokemonCardData | null;
    isOpen: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const displayPackTargetName = computed(() => cardPackSourceLabel(props.card));

const packShopUrl = computed(() => cardPackShopHref(props.card));

const attacksList = computed(() => {
    if (!props.card || !props.card.attacks) {
        return [];
    }

    if (Array.isArray(props.card.attacks)) {
        return props.card.attacks.filter((a) => a && a.name);
    }

    if (typeof props.card.attacks === 'object') {
        return Object.values(props.card.attacks).filter(
            (a: any) => a && a.name,
        );
    }

    return [];
});

const energyCostList = (costStr: string | null | undefined) => {
    if (!costStr) {
        return [];
    }

    return costStr.split('').map((char) => {
        switch (char.toUpperCase()) {
            case 'G':
                return 'Grass';
            case 'R':
                return 'Fire';
            case 'W':
                return 'Water';
            case 'L':
                return 'Lightning';
            case 'P':
                return 'Psychic';
            case 'F':
                return 'Fighting';
            case 'D':
                return 'Darkness';
            case 'M':
                return 'Metal';
            case 'N':
                return 'Dragon';
            case 'Y':
                return 'Fairy';
            default:
                return 'Colorless';
        }
    });
};

const shouldShowExSuffix = computed(() => {
    if (!props.card?.ex) {
        return false;
    }

    const name = (props.card?.name || '').trim().toLowerCase();

    return !name.endsWith('ex') && !name.endsWith(' ex');
});

const isCardOwned = computed(() => {
    if (!props.card) {
        return false;
    }

    return props.card.is_owned === true || (props.card.quantity ?? 0) > 0;
});
</script>

<template>
    <div
        v-if="isOpen && card"
        class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/80 p-0 backdrop-blur-md sm:items-center sm:p-4"
        @click.self="emit('close')"
    >
        <div
            class="pb-safe relative flex max-h-[92dvh] w-full max-w-4xl animate-in flex-col overflow-hidden rounded-t-3xl border border-slate-700/80 bg-slate-900 text-foreground shadow-2xl duration-200 fade-in slide-in-from-bottom-6 sm:rounded-3xl sm:zoom-in-95 md:flex-row"
        >
            <!-- Mobile Pull / Drag Indicator Handle -->
            <div class="flex w-full justify-center pt-2.5 pb-1 md:hidden">
                <div class="h-1.5 w-12 rounded-full bg-slate-600"></div>
            </div>

            <!-- Close Button -->
            <button
                class="absolute top-3.5 right-3.5 z-20 flex h-8 w-8 items-center justify-center rounded-full border border-slate-600 bg-slate-800/80 text-slate-300 transition-colors hover:bg-slate-700 hover:text-white sm:h-9 sm:w-9"
                @click="emit('close')"
            >
                <svg
                    class="h-4 w-4 sm:h-5 sm:w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>

            <!-- Left: 3D Holographic Card View -->
            <div
                class="flex shrink-0 flex-col items-center justify-center border-b border-slate-800 bg-gradient-to-b from-slate-800/50 to-slate-950/60 p-4 sm:p-6 md:w-1/2 md:border-r md:border-b-0 md:p-8"
            >
                <CardHolo
                    :card="card"
                    size="lg"
                    :interactive="true"
                    :flipped="isCardOwned"
                    :show-quantity="false"
                    :show-rarity-badge="false"
                    :enable-gyroscope="true"
                    class="drop-shadow-[0_20px_35px_rgba(0,0,0,0.6)]"
                />
            </div>

            <!-- Right: Detailed Information & Stats -->
            <div
                class="touch-scroll flex flex-1 flex-col justify-between overflow-y-auto p-4 sm:p-6 md:w-1/2 md:p-8"
            >
                <!-- Owned Card Information -->
                <div v-if="isCardOwned" class="space-y-3.5 sm:space-y-4">
                    <!-- Header: Name, HP, Stage, Type -->
                    <div class="pr-10 sm:pr-12">
                        <div class="flex items-center justify-between gap-3">
                            <h2
                                class="flex items-center gap-1.5 text-xl font-black tracking-tight text-white sm:gap-2 sm:text-2xl md:text-3xl"
                            >
                                {{ card.name }}
                                <span
                                    v-if="shouldShowExSuffix"
                                    class="text-base font-extrabold text-amber-400 sm:text-lg"
                                    >ex</span
                                >
                            </h2>
                            <div
                                v-if="card.health"
                                class="flex shrink-0 items-center gap-1.5 rounded-full border border-red-500/30 bg-red-500/10 px-3 py-0.5 text-sm font-black text-red-400 shadow-sm sm:text-base"
                            >
                                <span
                                    class="text-[10px] font-bold tracking-wider text-red-400/80 uppercase"
                                    >{{ t('ptcg.card_detail.hp') }}</span
                                >
                                <span>{{ card.health }}</span>
                            </div>
                        </div>

                        <div
                            class="mt-1.5 flex flex-wrap items-center gap-1.5 sm:mt-2 sm:gap-2"
                        >
                            <EnergyIcon
                                v-if="card.subtype"
                                :type="card.subtype"
                                size="sm"
                                :show-label="true"
                            />
                            <span
                                v-if="card.stage"
                                class="rounded-md border border-slate-700 bg-slate-800 px-2 py-0.5 text-xs font-semibold text-slate-300"
                            >
                                {{ card.stage }}
                            </span>
                            <span
                                v-if="card.evolves_from"
                                class="text-xs text-slate-400"
                            >
                                {{
                                    t('ptcg.card_detail.evolves_from', {
                                        name: card.evolves_from,
                                    })
                                }}
                            </span>
                            <RarityBadge
                                v-if="card.rarity"
                                :rarity="card.rarity"
                                size="sm"
                                :show-text="true"
                            />
                        </div>
                    </div>

                    <!-- Ability (if exists) -->
                    <div
                        v-if="card.ability && card.ability.exists"
                        class="space-y-1 rounded-xl border border-red-900/50 bg-red-950/30 p-2.5 sm:p-3"
                    >
                        <div
                            class="flex items-center gap-1.5 text-xs font-bold tracking-wide text-red-400 uppercase sm:text-sm"
                        >
                            <svg
                                class="h-3.5 w-3.5 sm:h-4 sm:w-4"
                                viewBox="0 0 24 24"
                                fill="currentColor"
                            >
                                <path
                                    d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"
                                />
                            </svg>
                            {{
                                t('ptcg.card_detail.ability', {
                                    name: card.ability.name,
                                })
                            }}
                        </div>
                        <FormattedCardText
                            :text="card.ability.effect"
                            class="block text-xs leading-relaxed text-slate-300"
                        />
                    </div>

                    <!-- Attacks Section -->
                    <div
                        v-if="attacksList.length > 0"
                        class="space-y-2 sm:space-y-2.5"
                    >
                        <h3
                            class="text-[11px] font-bold tracking-wider text-slate-400 uppercase sm:text-xs"
                        >
                            {{ t('ptcg.card_detail.attacks') }}
                        </h3>
                        <div
                            v-for="(atk, idx) in attacksList"
                            :key="idx"
                            class="space-y-1 rounded-xl border border-slate-700/60 bg-slate-800/60 p-2.5 sm:p-3"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <div class="flex items-center gap-0.5">
                                        <EnergyIcon
                                            v-for="(
                                                energy, eIdx
                                            ) in energyCostList(atk.cost)"
                                            :key="eIdx"
                                            :type="energy"
                                            size="xs"
                                        />
                                    </div>
                                    <span
                                        class="text-xs font-bold text-white sm:text-sm"
                                        >{{ atk.name }}</span
                                    >
                                </div>
                                <span
                                    v-if="atk.damage"
                                    class="text-base font-black text-amber-400 sm:text-lg"
                                >
                                    {{ atk.damage }}
                                </span>
                            </div>
                            <div
                                v-if="atk.effect"
                                class="mt-1 text-xs leading-relaxed text-slate-300"
                            >
                                <FormattedCardText :text="atk.effect" />
                            </div>
                        </div>
                    </div>

                    <!-- Weakness & Retreat -->
                    <div
                        class="grid grid-cols-2 gap-2 border-t border-slate-800 pt-2 text-xs"
                    >
                        <div
                            class="flex items-center gap-1.5 rounded-lg bg-slate-800/40 p-2 sm:gap-2"
                        >
                            <span class="font-semibold text-slate-400">{{
                                t('ptcg.card_detail.weakness')
                            }}</span>
                            <EnergyIcon
                                v-if="card.weakness"
                                :type="card.weakness"
                                size="xs"
                                :show-label="true"
                            />
                            <span v-else class="text-slate-500">{{
                                t('ptcg.card_detail.none')
                            }}</span>
                        </div>
                        <div
                            class="flex items-center gap-1.5 rounded-lg bg-slate-800/40 p-2 sm:gap-2"
                        >
                            <span class="font-semibold text-slate-400">{{
                                t('ptcg.card_detail.retreat')
                            }}</span>
                            <div
                                v-if="card.retreat && card.retreat > 0"
                                class="flex gap-0.5"
                            >
                                <EnergyIcon
                                    v-for="r in card.retreat"
                                    :key="r"
                                    type="Colorless"
                                    size="xs"
                                />
                            </div>
                            <span v-else class="text-slate-500">0</span>
                        </div>
                    </div>

                    <!-- Flavour Text -->
                    <p
                        v-if="card.flavour_text"
                        class="rounded-xl border border-slate-800/80 bg-slate-950/40 p-2.5 text-xs leading-relaxed text-slate-400 italic sm:p-3"
                    >
                        "{{ card.flavour_text }}"
                    </p>

                    <!-- Meta details: Set, Artist, Points, Owned Count -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-y-1 border-t border-slate-800 pt-2 text-[10px] text-slate-400 sm:text-[11px]"
                    >
                        <div>
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.set')
                            }}</span>
                            {{ card.set_name || card.set_code }}
                            <span v-if="card.pack">({{ card.pack }})</span>
                        </div>
                        <div v-if="card.artist">
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.illus')
                            }}</span>
                            {{ card.artist }}
                        </div>
                        <div v-if="card.pack_points">
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.craft')
                            }}</span>
                            {{ card.pack_points }} pts
                        </div>
                    </div>
                </div>

                <!-- Unowned Card Placeholder Information -->
                <div v-else class="space-y-4">
                    <div class="pr-10 sm:pr-12">
                        <div class="flex items-center justify-between gap-3">
                            <h2
                                class="flex items-center gap-1.5 text-xl font-black tracking-tight text-slate-200 sm:gap-2 sm:text-2xl md:text-3xl"
                            >
                                {{ card.name }}
                                <span
                                    v-if="shouldShowExSuffix"
                                    class="text-base font-extrabold text-amber-400/80 sm:text-lg"
                                    >ex</span
                                >
                            </h2>
                            <span
                                class="font-mono text-xs font-bold text-slate-400"
                            >
                                #{{
                                    card.deck_builder_nr ||
                                    card.id.split('-')[1]
                                }}
                            </span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <RarityBadge
                                v-if="card.rarity"
                                :rarity="card.rarity"
                                size="sm"
                                :show-text="true"
                            />
                            <span
                                class="rounded-md border border-slate-700 bg-slate-800 px-2 py-0.5 text-xs font-semibold text-slate-400"
                            >
                                {{ t('ptcg.card_detail.not_yet_obtained') }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="space-y-2 rounded-2xl border border-slate-800 bg-slate-950/60 p-4 text-center sm:p-5"
                    >
                        <p
                            class="text-xs font-semibold text-slate-300 sm:text-sm"
                        >
                            {{ t('ptcg.card_detail.this_card_not_collected') }}
                        </p>
                        <p class="text-xs leading-relaxed text-slate-400">
                            {{ t('ptcg.card_detail.pack_shop_prefix') }}
                            <Link
                                :href="packShopUrl"
                                class="inline-flex items-center gap-1 font-bold text-amber-400 underline decoration-amber-400/40 underline-offset-4 transition-colors hover:text-amber-300 hover:decoration-amber-300"
                                @click="emit('close')"
                            >
                                <span>{{ displayPackTargetName }}</span>
                                <ExternalLink class="h-3.5 w-3.5 shrink-0" />
                            </Link>
                            {{ t('ptcg.card_detail.pack_shop_suffix') }}
                        </p>
                    </div>

                    <div
                        class="space-y-2.5 rounded-xl border border-slate-800/80 bg-slate-950/40 p-3.5 text-xs text-slate-400"
                    >
                        <div class="flex justify-between">
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.expansion_set')
                            }}</span>
                            <span class="font-semibold text-slate-300">{{
                                card.set_name || card.set_code
                            }}</span>
                        </div>
                        <div v-if="card.pack" class="flex justify-between">
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.booster_pack')
                            }}</span>
                            <span class="font-semibold text-slate-300">{{
                                card.pack
                            }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.card_slot')
                            }}</span>
                            <span class="font-mono text-slate-300"
                                >#{{
                                    card.deck_builder_nr ||
                                    card.id.split('-')[1]
                                }}</span
                            >
                        </div>
                        <div
                            v-if="card.pack_points"
                            class="flex justify-between"
                        >
                            <span class="text-slate-500">{{
                                t('ptcg.card_detail.crafting_cost')
                            }}</span>
                            <span class="font-semibold text-amber-400"
                                >{{ card.pack_points }} pts</span
                            >
                        </div>
                    </div>
                </div>

                <!-- User Ownership Status Footer -->
                <div
                    class="mt-4 flex items-center justify-between border-t border-slate-800 pt-3 sm:mt-6 sm:pt-4"
                >
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] text-slate-400 sm:text-xs">{{
                            t('ptcg.card_detail.in_collection')
                        }}</span>
                        <span
                            class="rounded-full px-2 py-0.5 text-xs font-black sm:px-2.5"
                            :class="
                                (card.quantity ?? 0) > 0
                                    ? 'border border-amber-500/40 bg-amber-500/20 text-amber-300'
                                    : 'bg-slate-800 text-slate-400'
                            "
                        >
                            {{
                                (card.quantity ?? 0) > 0
                                    ? t('ptcg.card_detail.owned', {
                                          count: card.quantity,
                                      })
                                    : t('ptcg.card_detail.not_owned')
                            }}
                        </span>
                    </div>

                    <button
                        class="rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-slate-700 active:scale-95"
                        @click="emit('close')"
                    >
                        {{ t('ptcg.card_detail.close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
