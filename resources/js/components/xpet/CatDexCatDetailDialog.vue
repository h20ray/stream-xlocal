<script setup lang="ts">
import {
    Check,
    Coins,
    Compass,
    Gift,
    HelpCircle,
    Shirt,
    Sparkles,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';
import type { XPetSkin } from '@/composables/xpet/useXPetData';

const EVOLUTION_WINDOW_BY_RARITY: Record<
    string,
    { minDay: number; maxDay: number }
> = {
    common: { minDay: 3, maxDay: 10 },
    uncommon: { minDay: 12, maxDay: 28 },
    rare: { minDay: 35, maxDay: 65 },
    epic: { minDay: 75, maxDay: 90 },
    legendary: { minDay: 100, maxDay: 120 },
};

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        open?: boolean;
        skin?: XPetSkin | null;
        isUnlocked?: boolean;
        isEquipped?: boolean;
        duplicateCount?: number;
        refundAmount?: number;
        isEquipping?: boolean;
        isSelling?: boolean;
    }>(),
    {
        open: false,
        skin: null,
        isUnlocked: false,
        isEquipped: false,
        duplicateCount: 0,
        refundAmount: 10,
        isEquipping: false,
        isSelling: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'equip', skinName: string): void;
    (e: 'sell', payload: { rarity: string; skinName: string }): void;
}>();

const skinName = computed(() => props.skin?.name || 'Cat');
const displayName = computed(() => props.skin?.displayName || skinName.value);
const rarity = computed(() => (props.skin?.rarity || 'common').toLowerCase());
const activeColor = computed(() => QUALITY_COLORS[rarity.value] || '#0D9488');

const obtainGachaLabel = computed(() => {
    if (rarity.value === 'special') {
        return t('xpet.dex.obtain_special_event');
    }

    return t('xpet.dex.obtain_gacha_tier', {
        tier: t(`xpet.dex.rarity_${rarity.value}`),
    });
});

const obtainEvolutionLabel = computed(() => {
    const window = EVOLUTION_WINDOW_BY_RARITY[rarity.value];

    if (!window) {
        return null;
    }

    return t('xpet.dex.obtain_evolution_stage', {
        stage: t(`xpet.dex.rarity_${rarity.value}`),
        minDay: window.minDay,
        maxDay: window.maxDay,
    });
});

function handleEquip() {
    emit('equip', skinName.value);
    emit('update:open', false);
}

function handleSell() {
    emit('sell', { rarity: rarity.value, skinName: skinName.value });
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => emit('update:open', val)">
        <DialogContent
            class="w-[92vw] max-w-sm overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:max-w-md"
        >
            <!-- Header -->
            <DialogHeader
                class="border-b border-border bg-muted/20 px-5 py-3.5 sm:px-6 sm:py-4"
            >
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
                            {{
                                isUnlocked
                                    ? displayName
                                    : $t('xpet.dex.mystery_name')
                            }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ $t('xpet.dex.details_title') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Body Content -->
            <div
                class="relative flex flex-col items-center justify-center p-6 text-center"
            >
                <!-- Glowing Aura -->
                <div
                    class="pointer-events-none absolute size-56 rounded-full opacity-25 blur-3xl"
                    :style="{ backgroundColor: activeColor }"
                />

                <div class="relative z-10 flex w-full flex-col items-center">
                    <!-- Live Pedestal Preview or Mystery Silhouette -->
                    <div class="relative my-2 flex items-center justify-center">
                        <div
                            :style="
                                isUnlocked
                                    ? undefined
                                    : { filter: 'brightness(0) opacity(0.35)' }
                            "
                        >
                            <XPetStagePedestal
                                :skin="skinName"
                                :size="140"
                                :rarity="rarity"
                                :animated="isUnlocked"
                            />
                        </div>
                        <div
                            v-if="!isUnlocked"
                            class="pointer-events-none absolute flex size-10 items-center justify-center rounded-full border border-border/60 bg-background/80 text-muted-foreground shadow-sm backdrop-blur-xs motion-safe:animate-pulse"
                        >
                            <HelpCircle class="size-5" />
                        </div>
                    </div>

                    <!-- Skin Name -->
                    <h3
                        class="mt-2 text-xl font-black text-foreground"
                        :style="{ color: isUnlocked ? activeColor : undefined }"
                    >
                        {{
                            isUnlocked
                                ? displayName
                                : $t('xpet.dex.mystery_name')
                        }}
                    </h3>

                    <!-- Rarity & Ownership Badges -->
                    <div class="mt-2 flex items-center gap-2">
                        <span
                            class="rounded-full border px-3 py-0.5 text-[10px] font-bold tracking-wider uppercase shadow-xs"
                            :style="{
                                color: activeColor,
                                borderColor: `${activeColor}40`,
                                backgroundColor: `${activeColor}15`,
                            }"
                        >
                            {{ $t(`xpet.dex.rarity_${rarity}`) }}
                        </span>

                        <span
                            v-if="isUnlocked"
                            class="rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400"
                        >
                            {{
                                isEquipped
                                    ? $t('xpet.wardrobe.equipped')
                                    : $t('xpet.dex.unlocked')
                            }}
                        </span>
                        <span
                            v-else
                            class="rounded-full border border-muted-foreground/30 bg-muted px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ $t('xpet.dex.locked') }}
                        </span>
                    </div>

                    <!-- How to Obtain Card -->
                    <div
                        class="mt-4 w-full space-y-1.5 rounded-2xl border border-border/70 bg-muted/35 p-3 text-left"
                    >
                        <div
                            class="flex items-center gap-1.5 text-[10px] font-black tracking-wider text-muted-foreground uppercase"
                        >
                            <Compass class="size-3 text-primary" />
                            <span>{{ $t('xpet.dex.how_to_obtain') }}</span>
                        </div>
                        <div
                            class="flex items-center gap-2 text-xs font-bold text-foreground"
                        >
                            <Gift class="size-3.5 shrink-0 text-amber-500" />
                            <span>{{ obtainGachaLabel }}</span>
                        </div>
                        <div
                            v-if="obtainEvolutionLabel"
                            class="flex items-center gap-2 text-xs font-bold text-foreground"
                        >
                            <Sparkles class="size-3.5 shrink-0 text-primary" />
                            <span>{{ obtainEvolutionLabel }}</span>
                        </div>
                    </div>

                    <!-- Duplicate Info -->
                    <div
                        v-if="duplicateCount > 0"
                        class="mt-3 w-full rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-xs font-bold text-amber-600 dark:text-amber-400"
                    >
                        {{
                            $t('xpet.dex.duplicate_copies', {
                                count: duplicateCount,
                            })
                        }}
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="border-t border-border bg-muted/20 p-4">
                <div v-if="isUnlocked" class="flex items-center gap-2">
                    <Button
                        v-if="!isEquipped"
                        type="button"
                        class="flex-1 rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                        :disabled="isEquipping"
                        @click="handleEquip"
                    >
                        <Shirt class="mr-1.5 size-4" />
                        {{ $t('xpet.wardrobe.equip_skin') }}
                    </Button>
                    <Button
                        v-else
                        type="button"
                        disabled
                        variant="outline"
                        class="flex-1 rounded-2xl"
                    >
                        <Check class="mr-1.5 size-4" />
                        {{ $t('xpet.wardrobe.equipped') }}
                    </Button>

                    <Button
                        v-if="duplicateCount > 0"
                        type="button"
                        variant="secondary"
                        :disabled="isSelling"
                        class="rounded-2xl bg-amber-500/15 text-amber-600 hover:bg-amber-500/25 dark:text-amber-400"
                        @click="handleSell"
                    >
                        <Coins class="mr-1.5 size-4" />
                        {{
                            $t('xpet.dex.sell_duplicate_btn', {
                                amount: refundAmount,
                            })
                        }}
                    </Button>
                </div>
                <div v-else>
                    <p class="text-center text-xs text-muted-foreground">
                        {{ $t('xpet.dex.locked_hint') }}
                    </p>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
