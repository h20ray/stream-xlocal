<script setup lang="ts">
import { Sparkles, Zap } from '@lucide/vue';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';
import type { RevealSkinData } from '@/components/xpet/CatGachaRevealDialog.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';

export type RevealPhase =
    'dropping' | 'charging' | 'fakeout' | 'flash' | 'revealed';

defineProps<{
    phase: RevealPhase;
    stageColor: string;
    tier?: GachaTier | null;
    focusedItem: RevealSkinData | null;
    focusedSkinName: string;
    focusedRarity: string;
    displayName: string;
    results: RevealSkinData[];
    selectedIndex: number;
    isMultiPull: boolean;
    newCount: number;
    autoRecycledCoins: number;
}>();

const emit = defineEmits<{
    (e: 'stage-click'): void;
    (e: 'select-index', index: number): void;
}>();
</script>

<template>
    <div
        :role="phase !== 'revealed' ? 'button' : undefined"
        :tabindex="phase !== 'revealed' ? 0 : undefined"
        :aria-label="
            phase !== 'revealed' ? $t('xpet.gacha.tap_to_reveal') : undefined
        "
        class="relative z-10 flex min-h-[310px] w-full flex-col items-center justify-center overflow-hidden px-5 py-5 text-center select-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
        :class="phase !== 'revealed' ? 'cursor-pointer' : ''"
        @click="emit('stage-click')"
        @keydown.enter.self.prevent="
            phase !== 'revealed' && emit('stage-click')
        "
        @keydown.space.self.prevent="
            phase !== 'revealed' && emit('stage-click')
        "
    >
        <!-- Rarity Radial Aura -->
        <div
            class="pointer-events-none absolute inset-0 transition-all duration-500"
            :style="{
                background: `radial-gradient(circle at 50% 45%, ${stageColor}38 0%, ${stageColor}0e 60%, transparent 100%)`,
            }"
        />

        <!-- White-Out Flash & Shockwave (Beat 3) -->
        <div
            v-if="phase === 'flash'"
            class="gacha-flash pointer-events-none absolute inset-0 z-30 bg-white"
        />
        <div
            v-if="phase === 'flash' || phase === 'fakeout'"
            class="gacha-shockwave pointer-events-none absolute z-20 size-36 rounded-full border-4"
            :style="{ borderColor: stageColor }"
        />

        <!-- Beats 1-2: Box Drop, Charge & Fake-Out Crack -->
        <div
            v-if="
                phase === 'dropping' ||
                phase === 'charging' ||
                phase === 'fakeout'
            "
            class="relative z-10 flex flex-col items-center justify-center py-4"
        >
            <div
                class="relative flex size-40 items-center justify-center"
                :class="{
                    'gacha-drop-in': phase === 'dropping',
                    'gacha-vibrate':
                        phase === 'charging' || phase === 'fakeout',
                }"
            >
                <div
                    class="pointer-events-none absolute inset-2 rounded-full opacity-70 blur-2xl transition-colors duration-300"
                    :style="{ backgroundColor: stageColor }"
                />
                <img
                    :src="
                        tier?.closedAsset ||
                        '/images/xpet/ui/AdventDrawer_Closed-0.png'
                    "
                    class="relative z-10 size-32 object-contain drop-shadow-xl"
                    alt=""
                />
            </div>

            <span
                v-if="phase === 'fakeout'"
                class="mt-3 inline-flex animate-bounce items-center gap-1 rounded-full px-3 py-1 text-xs font-black text-white shadow-lg"
                :style="{ backgroundColor: stageColor }"
            >
                <Zap class="size-3.5" />
                {{ $t('xpet.gacha.upgrade_fakeout') }}
            </span>
            <p
                v-else
                class="mt-3 text-xs font-bold text-muted-foreground motion-safe:animate-pulse"
            >
                {{ $t('xpet.gacha.tap_to_reveal') }}
            </p>
        </div>

        <!-- Beat 4: Revealed Companion on Shared Pedestal (+ 5x Grid) -->
        <div
            v-else-if="phase === 'revealed' && focusedItem"
            class="relative z-10 flex w-full animate-in flex-col items-center duration-300 zoom-in-95"
        >
            <div
                class="mb-2 flex flex-wrap items-center justify-center gap-1.5"
            >
                <span
                    v-if="focusedItem.is_new"
                    class="inline-flex items-center gap-1 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-3 py-0.5 text-[11px] font-black tracking-wider text-emerald-600 uppercase shadow-xs dark:text-emerald-400"
                >
                    <Sparkles class="size-3" />
                    {{ $t('xpet.gacha.new_unlock') }}
                </span>
                <span
                    v-else-if="focusedItem.auto_sold"
                    class="inline-flex items-center gap-1 rounded-full border border-amber-500/40 bg-amber-500/15 px-3 py-0.5 text-[11px] font-black text-amber-600 shadow-xs dark:text-amber-400"
                >
                    <Sparkles class="size-3" />
                    {{
                        $t('xpet.gacha.starlight_recycle_badge', {
                            amount: focusedItem.refund_coins,
                        })
                    }}
                </span>
                <span
                    v-else
                    class="inline-flex items-center gap-1 rounded-full border border-amber-500/40 bg-amber-500/15 px-3 py-0.5 text-[11px] font-black text-amber-600 shadow-xs dark:text-amber-400"
                >
                    {{ $t('xpet.gacha.duplicate_tag') }}
                </span>
                <span
                    v-if="focusedItem.pity_triggered"
                    class="inline-flex items-center gap-1 rounded-full border border-violet-500/40 bg-violet-500/15 px-2.5 py-0.5 text-[10px] font-black text-violet-600 dark:text-violet-300"
                >
                    <Zap class="size-3" />
                    {{ $t('xpet.gacha.pity_triggered') }}
                </span>
            </div>

            <XPetStagePedestal
                :skin="focusedSkinName"
                :rarity="focusedRarity"
                :size="isMultiPull ? 128 : 152"
                :animated="true"
                :label="displayName"
                :sublabel="$t(`xpet.dex.rarity_${focusedRarity}`)"
            />

            <!-- 5x Multi-Pull Interactive Card Grid + Summary Bar -->
            <div v-if="isMultiPull" class="mt-4 w-full space-y-2">
                <div class="grid grid-cols-5 gap-1.5">
                    <button
                        v-for="(item, idx) in results"
                        :key="`${item.skin}-${idx}`"
                        type="button"
                        :aria-pressed="selectedIndex === idx"
                        :aria-label="`${item.skin} (${$t(`xpet.dex.rarity_${item.rarity.toLowerCase()}`)})`"
                        class="relative flex cursor-pointer flex-col items-center rounded-xl border p-1.5 transition-all"
                        :class="
                            selectedIndex === idx
                                ? 'scale-105 bg-card shadow-md ring-2 ring-primary'
                                : 'bg-card/60 opacity-85 hover:opacity-100'
                        "
                        :style="{
                            borderColor: `${QUALITY_COLORS[item.rarity.toLowerCase()] || '#0D9488'}65`,
                        }"
                        @click.stop="emit('select-index', idx)"
                    >
                        <img
                            :src="`/images/xpet/skins/${item.skin.replace(/\.+$/, '')}/left.png`"
                            class="size-10 object-contain"
                            alt=""
                        />
                        <span
                            class="mt-0.5 rounded-full px-1 text-[8px] font-black uppercase"
                            :class="
                                item.is_new
                                    ? 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-amber-500/20 text-amber-600 dark:text-amber-400'
                            "
                        >
                            {{
                                item.is_new
                                    ? $t('xpet.gacha.new_unlock')
                                    : item.auto_sold
                                      ? `+${item.refund_coins}`
                                      : $t('xpet.gacha.duplicate_tag')
                            }}
                        </span>
                    </button>
                </div>

                <div
                    class="flex items-center justify-center gap-3 rounded-xl bg-muted/40 px-3 py-1.5 text-[11px] font-bold text-muted-foreground"
                >
                    <span>
                        {{
                            $t('xpet.gacha.multi_summary_new', {
                                count: newCount,
                            })
                        }}
                    </span>
                    <span v-if="autoRecycledCoins > 0" class="text-amber-500">
                        {{
                            $t('xpet.gacha.multi_summary_recycled', {
                                coins: autoRecycledCoins,
                            })
                        }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes gacha-drop {
    0% {
        transform: translateY(-90px) scale(0.7);
        opacity: 0;
    }
    65% {
        transform: translateY(8px) scale(1.06, 0.92);
        opacity: 1;
    }
    100% {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

@keyframes gacha-charge-vibrate {
    0%,
    100% {
        transform: translate3d(0, 0, 0) rotate(0deg) scale(1.04);
    }
    25% {
        transform: translate3d(-4px, -2px, 0) rotate(-4deg) scale(1.1);
    }
    50% {
        transform: translate3d(4px, 2px, 0) rotate(4deg) scale(1.13);
    }
    75% {
        transform: translate3d(-3px, 2px, 0) rotate(-3deg) scale(1.15);
    }
}

@keyframes gacha-flash-out {
    0% {
        opacity: 0.95;
    }
    100% {
        opacity: 0;
    }
}

@keyframes gacha-shockwave-expand {
    0% {
        transform: scale(0.3);
        opacity: 0.9;
    }
    100% {
        transform: scale(3.2);
        opacity: 0;
    }
}

.gacha-drop-in {
    animation: gacha-drop 0.35s cubic-bezier(0.34, 1.4, 0.64, 1) forwards;
}

.gacha-vibrate {
    animation: gacha-charge-vibrate 0.14s infinite ease-in-out;
}

.gacha-flash {
    animation: gacha-flash-out 0.24s ease-out forwards;
}

.gacha-shockwave {
    animation: gacha-shockwave-expand 0.45s ease-out forwards;
}

@media (prefers-reduced-motion: reduce) {
    .gacha-drop-in,
    .gacha-vibrate,
    .gacha-flash,
    .gacha-shockwave {
        animation: none !important;
    }
}
</style>
