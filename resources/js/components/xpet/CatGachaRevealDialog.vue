<script setup lang="ts">
import { Sparkles, Coins, Check, Shirt } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import { useXPetData } from '@/composables/xpet/useXPetData';

export interface RevealSkinData {
    skin: string;
    rarity: string;
    is_new: boolean;
    refund_coins: number;
    coins_spent: number;
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        result?: RevealSkinData | null;
    }>(),
    {
        open: false,
        result: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'equip', skin: string): void;
    (e: 'keep', skin: string): void;
    (e: 'sell', payload: { rarity: string; skin: string }): void;
}>();

const { findSkin } = useXPetData();

// Cinematic phase: 1 (shaking) -> 2 (flare) -> 3 (silhouette) -> 4 (reveal)
const phase = ref<1 | 2 | 3 | 4>(1);

const skinName = computed(() => props.result?.skin || 'Cat');
const rarity = computed(() => (props.result?.rarity || 'common').toLowerCase());
const isNew = computed(() => Boolean(props.result?.is_new));
const refundCoins = computed(() => props.result?.refund_coins || 10);

const activeColor = computed(() => QUALITY_COLORS[rarity.value] || '#0D9488');
const displayName = computed(
    () => findSkin(skinName.value)?.displayName || skinName.value,
);

let phaseTimer1: ReturnType<typeof setTimeout> | null = null;
let phaseTimer2: ReturnType<typeof setTimeout> | null = null;
let phaseTimer3: ReturnType<typeof setTimeout> | null = null;

function startCinematicSequence() {
    clearTimers();
    phase.value = 1;

    phaseTimer1 = setTimeout(() => {
        phase.value = 2;
    }, 600);

    phaseTimer2 = setTimeout(() => {
        phase.value = 3;
    }, 1200);

    phaseTimer3 = setTimeout(() => {
        phase.value = 4;
    }, 1800);
}

function clearTimers() {
    if (phaseTimer1) {
        clearTimeout(phaseTimer1);
    }

    if (phaseTimer2) {
        clearTimeout(phaseTimer2);
    }

    if (phaseTimer3) {
        clearTimeout(phaseTimer3);
    }

    phaseTimer1 = null;
    phaseTimer2 = null;
    phaseTimer3 = null;
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen && props.result) {
            startCinematicSequence();
        } else {
            clearTimers();
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearTimers();
});

function handleEquip() {
    emit('equip', skinName.value);
    emit('update:open', false);
}

function handleKeep() {
    emit('keep', skinName.value);
    emit('update:open', false);
}

function handleSell() {
    emit('sell', { rarity: rarity.value, skin: skinName.value });
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="max-w-md overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <!-- Header -->
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 items-center justify-center rounded-xl shadow-xs"
                        :style="{
                            backgroundColor: `${activeColor}20`,
                            color: activeColor,
                        }"
                    >
                        <Sparkles class="size-5" />
                    </div>
                    <div>
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{ $t('xpet.gacha.reveal_title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ $t('xpet.gacha.reveal_subtitle') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Cinematic Stage Body -->
            <div
                class="relative flex min-h-[300px] flex-col items-center justify-center overflow-hidden p-6 text-center"
            >
                <!-- Dynamic Glow Backdrop -->
                <div
                    class="pointer-events-none absolute size-72 rounded-full opacity-40 blur-3xl transition-all duration-700"
                    :style="{
                        backgroundColor: activeColor,
                        transform: phase === 4 ? 'scale(1.2)' : 'scale(0.8)',
                    }"
                />

                <!-- Phase 1: Mystery Box Shaking -->
                <div
                    v-if="phase === 1"
                    class="relative z-10 flex flex-col items-center gap-4"
                >
                    <div
                        class="flex size-24 animate-bounce items-center justify-center rounded-3xl border-2 border-dashed border-primary/60 bg-muted/60 p-4 shadow-xl"
                    >
                        <Sparkles class="size-10 animate-pulse text-primary" />
                    </div>
                    <p
                        class="animate-pulse text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('xpet.gacha.opening_box') }}
                    </p>
                </div>

                <!-- Phase 2: Radiant Light Beam -->
                <div
                    v-else-if="phase === 2"
                    class="relative z-10 flex flex-col items-center gap-4"
                >
                    <div
                        class="size-28 animate-spin rounded-full border-4 border-t-transparent shadow-2xl"
                        :style="{
                            borderColor: activeColor,
                            borderTopColor: 'transparent',
                        }"
                    />
                    <p
                        class="text-xs font-black tracking-widest uppercase"
                        :style="{ color: activeColor }"
                    >
                        {{ $t('xpet.gacha.radiance_burst') }}
                    </p>
                </div>

                <!-- Phase 3: Silhouette Emergence -->
                <div
                    v-else-if="phase === 3"
                    class="relative z-10 flex animate-in flex-col items-center duration-300 zoom-in-75"
                >
                    <div class="opacity-40 brightness-0 invert-50">
                        <XPet
                            :skin="skinName"
                            :size="160"
                            :bob="false"
                            :interactive="false"
                        />
                    </div>
                    <p
                        class="mt-2 animate-pulse text-xs font-bold text-muted-foreground"
                    >
                        {{ $t('xpet.gacha.companion_arriving') }}
                    </p>
                </div>

                <!-- Phase 4: Full Unboxing Reveal -->
                <div
                    v-else-if="phase === 4"
                    class="relative z-10 flex animate-in flex-col items-center duration-300 zoom-in-90"
                >
                    <!-- Live Avatar -->
                    <div class="my-2 flex items-center justify-center">
                        <XPet
                            :skin="skinName"
                            :size="160"
                            :bob="true"
                            :interactive="false"
                        />
                    </div>

                    <!-- Skin Name & Rarity -->
                    <h3
                        class="mt-1 text-2xl font-black tracking-tight text-foreground"
                        :style="{ color: activeColor }"
                    >
                        {{ displayName }}
                    </h3>

                    <div class="mt-2 flex items-center gap-2">
                        <span
                            class="rounded-full border px-3 py-0.5 text-[10px] font-bold tracking-wider uppercase shadow-xs"
                            :style="{
                                color: activeColor,
                                borderColor: `${activeColor}40`,
                                backgroundColor: `${activeColor}15`,
                            }"
                        >
                            {{ rarity }}
                        </span>

                        <span
                            v-if="isNew"
                            class="rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400"
                        >
                            {{ $t('xpet.gacha.new_tag') }}
                        </span>
                        <span
                            v-else
                            class="rounded-full border border-amber-500/30 bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-amber-600 uppercase dark:text-amber-400"
                        >
                            {{ $t('xpet.gacha.duplicate_tag') }}
                        </span>
                    </div>

                    <!-- Duplicate Instant Refund Note -->
                    <div
                        v-if="!isNew"
                        class="mt-3 text-xs text-muted-foreground"
                    >
                        {{
                            $t('xpet.gacha.duplicate_explanation', {
                                amount: refundCoins,
                            })
                        }}
                    </div>
                </div>
            </div>

            <!-- Footer Actions (Available on Phase 4) -->
            <div
                v-if="phase === 4"
                class="border-t border-border bg-muted/20 p-4"
            >
                <div v-if="isNew" class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="flex-1 rounded-2xl"
                        @click="handleKeep"
                    >
                        <Check class="mr-1.5 size-4" />
                        {{ $t('xpet.gacha.save_to_collection') }}
                    </Button>
                    <Button
                        type="button"
                        class="flex-1 rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                        @click="handleEquip"
                    >
                        <Shirt class="mr-1.5 size-4" />
                        {{ $t('xpet.gacha.equip_now') }}
                    </Button>
                </div>
                <div v-else class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="flex-1 rounded-2xl"
                        @click="handleKeep"
                    >
                        <Check class="mr-1.5 size-4" />
                        {{ $t('xpet.gacha.keep_duplicate') }}
                    </Button>
                    <Button
                        type="button"
                        class="flex-1 rounded-2xl bg-amber-500 text-white shadow-md hover:bg-amber-600"
                        @click="handleSell"
                    >
                        <Coins class="mr-1.5 size-4" />
                        {{
                            $t('xpet.gacha.sell_for_refund', {
                                amount: refundCoins,
                            })
                        }}
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
