<script setup lang="ts">
import { Sparkles, Trophy } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import EvolutionCeremonyStage from '@/components/xpet/ceremony/EvolutionCeremonyStage.vue';
import type { EvolutionCeremonyPhase } from '@/components/xpet/ceremony/EvolutionCeremonyStage.vue';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import {
    prefersReducedMotion,
    safeConfetti,
    useCeremonyTimers,
} from '@/composables/xpet/useCeremonyEffects';
import { useXPetData } from '@/composables/xpet/useXPetData';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        fromStage?: string;
        newStage?: string;
        newSkin?: string;
        rarity?: string;
        coinsAwarded?: number;
        expAwarded?: number;
    }>(),
    {
        open: false,
        fromStage: 'cat',
        newStage: 'common',
        newSkin: 'Cat',
        rarity: 'common',
        coinsAwarded: 50,
        expAwarded: 100,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'close'): void;
}>();

const { t } = useI18n();
const { findSkin } = useXPetData();
const { playGachaCharge, playEvolution } = useXPetSfx();
const { schedule, clearTimers } = useCeremonyTimers();

const phase = ref<EvolutionCeremonyPhase>('surge');

const resolvedRarity = computed(() => {
    const raw = (props.rarity || props.newStage || 'common').toLowerCase();

    return QUALITY_COLORS[raw] ? raw : 'common';
});

const activeColor = computed(
    () => QUALITY_COLORS[resolvedRarity.value] || '#0D9488',
);

const skinDisplayName = computed(
    () => findSkin(props.newSkin)?.displayName || props.newSkin,
);

function stageLabel(stage: string): string {
    const key = stage.toLowerCase();

    if (key === 'cat') {
        return t('xpet.evolution.stage_cat');
    }

    const rarityKey = `xpet.dex.rarity_${key}`;
    const translated = t(rarityKey);

    return translated === rarityKey ? stage : translated;
}

function fireCelebrationConfetti(): void {
    const tier = resolvedRarity.value;
    const isHighTier = tier === 'epic' || tier === 'legendary';
    const colors = [activeColor.value, '#FBBF24', '#FFFFFF', '#F472B6'];

    safeConfetti({
        particleCount: isHighTier ? 110 : 65,
        spread: isHighTier ? 95 : 70,
        origin: { y: 0.52 },
        colors,
        zIndex: 9999,
    });

    if (isHighTier) {
        schedule(() => {
            safeConfetti({
                particleCount: 55,
                angle: 60,
                spread: 60,
                origin: { x: 0.15, y: 0.6 },
                colors,
                zIndex: 9999,
            });
            safeConfetti({
                particleCount: 55,
                angle: 120,
                spread: 60,
                origin: { x: 0.85, y: 0.6 },
                colors,
                zIndex: 9999,
            });
        }, 320);
    }
}

function playSequence(): void {
    clearTimers();

    if (prefersReducedMotion()) {
        phase.value = 'revealed';
        playEvolution();

        return;
    }

    phase.value = 'surge';
    playGachaCharge();

    schedule(() => {
        phase.value = 'flash';
    }, 1250);

    schedule(() => {
        phase.value = 'revealed';
        playEvolution();
        fireCelebrationConfetti();
    }, 1580);
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            playSequence();
        } else {
            clearTimers();
        }
    },
    { immediate: true },
);

function handleClose(): void {
    clearTimers();
    emit('update:open', false);
    emit('close');
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (val) => {
                if (!val) {
                    handleClose();
                }
            }
        "
    >
        <DialogContent
            class="w-[92vw] max-w-sm overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:max-w-md"
        >
            <!-- Header -->
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-2xl shadow-xs"
                        :style="{
                            backgroundColor: `${activeColor}20`,
                            color: activeColor,
                        }"
                    >
                        <Trophy class="size-5" />
                    </div>
                    <div class="text-left">
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{ $t('xpet.evolution.title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ $t('xpet.evolution.subtitle') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Ceremony Stage -->
            <EvolutionCeremonyStage
                :phase="phase"
                :active-color="activeColor"
                :new-skin="newSkin"
                :resolved-rarity="resolvedRarity"
                :skin-display-name="skinDisplayName"
                :from-stage-label="stageLabel(fromStage)"
                :new-stage-label="stageLabel(newStage)"
                :coins-awarded="coinsAwarded"
                :exp-awarded="expAwarded"
            />

            <!-- Footer -->
            <DialogFooter class="border-t border-border bg-muted/20 p-4">
                <Button
                    type="button"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="phase !== 'revealed'"
                    @click="handleClose"
                >
                    <Sparkles class="mr-1.5 size-4" />
                    {{ $t('xpet.evolution.continue_button') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
