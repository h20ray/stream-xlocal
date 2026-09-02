<script setup lang="ts">
import { Sparkles, Trophy } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import { useXPetData } from '@/composables/xpet/useXPetData';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        newStage?: string;
        newSkin?: string;
        rarity?: string;
        coinsAwarded?: number;
        expAwarded?: number;
    }>(),
    {
        open: false,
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

const { findSkin } = useXPetData();

const isRevealed = ref(false);
const activeColor = computed(() => {
    return QUALITY_COLORS[props.rarity.toLowerCase()] || '#0D9488';
});

const skinDisplayName = computed(() => {
    return findSkin(props.newSkin)?.displayName || props.newSkin;
});

let revealTimer: ReturnType<typeof setTimeout> | null = null;

function playSequence() {
    isRevealed.value = false;
    clearTimers();
    revealTimer = setTimeout(() => {
        isRevealed.value = true;
    }, 800);
}

function clearTimers() {
    if (revealTimer) {
        clearTimeout(revealTimer);
        revealTimer = null;
    }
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

onBeforeUnmount(() => {
    clearTimers();
});

function handleClose() {
    clearTimers();
    emit('update:open', false);
    emit('close');
}
</script>

<template>
    <Dialog :open="open" @update:open="handleClose">
        <DialogContent
            class="w-[92vw] max-w-sm overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:max-w-md"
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
                        <Trophy class="size-5" />
                    </div>
                    <div>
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

            <!-- Body -->
            <div
                class="relative flex min-h-[280px] flex-col items-center justify-center overflow-hidden p-6 text-center"
            >
                <!-- Glowing Ambient Flare -->
                <div
                    class="pointer-events-none absolute size-64 rounded-full opacity-35 blur-3xl transition-all duration-700"
                    :style="{ backgroundColor: activeColor }"
                />

                <div
                    v-if="!isRevealed"
                    class="flex flex-col items-center justify-center gap-3"
                >
                    <div
                        class="size-20 animate-spin rounded-full border-4 border-primary border-t-transparent"
                    />
                    <p
                        class="animate-pulse text-xs font-bold text-muted-foreground"
                    >
                        {{ $t('xpet.evolution.evolving') }}
                    </p>
                </div>

                <div
                    v-else
                    class="relative z-10 flex animate-in flex-col items-center duration-300 zoom-in-90"
                >
                    <!-- Live Sprite Preview -->
                    <div class="my-2 flex items-center justify-center">
                        <XPet
                            :skin="newSkin"
                            :size="160"
                            :bob="true"
                            :interactive="false"
                        />
                    </div>

                    <!-- Skin Name & Rarity -->
                    <h3
                        class="mt-2 text-xl font-black tracking-tight text-foreground"
                        :style="{ color: activeColor }"
                    >
                        {{ skinDisplayName }}
                    </h3>
                    <span
                        class="mt-1 rounded-full border px-3 py-0.5 text-[10px] font-bold tracking-wider uppercase shadow-xs"
                        :style="{
                            color: activeColor,
                            borderColor: `${activeColor}40`,
                            backgroundColor: `${activeColor}15`,
                        }"
                    >
                        {{ rarity }}
                    </span>

                    <!-- Bonus Rewards Banner -->
                    <div
                        class="mt-4 flex items-center gap-3 rounded-2xl border border-border/70 bg-muted/40 px-4 py-2 text-xs font-bold text-foreground"
                    >
                        <span class="text-amber-500"
                            >+{{ coinsAwarded }} {{ $t('xpet.coins') }}</span
                        >
                        <span class="text-muted-foreground">•</span>
                        <span class="text-primary">+{{ expAwarded }} EXP</span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <DialogFooter class="border-t border-border bg-muted/20 p-4">
                <Button
                    type="button"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    @click="handleClose"
                >
                    <Sparkles class="mr-1.5 size-4" />
                    {{ $t('xpet.evolution.claim_button') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
