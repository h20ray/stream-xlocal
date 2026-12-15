<script setup lang="ts">
import { Coins, Sparkles } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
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
import HatchEggStage from '@/components/xpet/ceremony/HatchEggStage.vue';
import HatchNamingStage from '@/components/xpet/ceremony/HatchNamingStage.vue';
import {
    prefersReducedMotion,
    safeConfetti,
    useCeremonyTimers,
} from '@/composables/xpet/useCeremonyEffects';
import { useXPetShared } from '@/composables/xpet/useXPet';
import { useXPetSfx } from '@/composables/xpet/useXPetSfx';

const EGG_SPRITES = [
    '/images/xpet/sprites/private-egg.e43f6512.png',
    '/images/xpet/sprites/private-hatching-1.2645c81f.png',
    '/images/xpet/sprites/private-hatching-2.9c7aea91.png',
];

const props = withDefaults(
    defineProps<{
        open?: boolean;
        starterSkin?: string;
        initialName?: string;
    }>(),
    {
        open: false,
        starterSkin: 'Cat',
        initialName: '',
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'hatched', payload: { welcomeCoins: number }): void;
    (e: 'dismiss'): void;
}>();

const { t } = useI18n();
const { hatchPet } = useXPetShared();
const { playEggCrack, playEvolution, playCoin } = useXPetSfx();
const { schedule, scheduleFrame, clearTimers } = useCeremonyTimers();

const tapCount = ref(0);
const isWobbling = ref(false);
const isFlashing = ref(false);
const isHatched = ref(false);
const isSubmitting = ref(false);
const errorMessage = ref('');
const petName = ref(props.initialName);

let isUnmounted = false;
let wobbleTimer: ReturnType<typeof setTimeout> | null = null;

const currentEggSprite = computed(
    () => EGG_SPRITES[Math.min(tapCount.value, EGG_SPRITES.length - 1)],
);

const eggPrompt = computed(() => {
    if (tapCount.value === 0) {
        return t('xpet.hatch.tap_prompt');
    }

    if (tapCount.value === 1) {
        return t('xpet.hatch.crack_1');
    }

    return t('xpet.hatch.crack_2');
});

function resetSequence(): void {
    clearTimers();
    wobbleTimer = null;
    tapCount.value = 0;
    isWobbling.value = false;
    isFlashing.value = false;
    isHatched.value = false;
    isSubmitting.value = false;
    errorMessage.value = '';
    petName.value = props.initialName || '';
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            resetSequence();
        } else {
            clearTimers();
        }
    },
    { immediate: true },
);

function handleEggTap(): void {
    if (isHatched.value || isFlashing.value) {
        return;
    }

    tapCount.value += 1;
    playEggCrack();

    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        try {
            navigator.vibrate(20);
        } catch {
            // ignore vibration errors
        }
    }

    if (tapCount.value < 3) {
        isWobbling.value = false;

        if (wobbleTimer) {
            clearTimeout(wobbleTimer);
        }

        scheduleFrame(() => {
            if (isUnmounted) {
                return;
            }

            isWobbling.value = true;
            wobbleTimer = schedule(() => {
                if (!isUnmounted) {
                    isWobbling.value = false;
                }
            }, 420);
        });

        return;
    }

    // 3rd tap: burst flash + hatch reveal!
    isFlashing.value = true;
    schedule(
        () => {
            if (isUnmounted) {
                return;
            }

            isFlashing.value = false;
            isHatched.value = true;
            playEvolution();

            safeConfetti({
                particleCount: 85,
                spread: 80,
                origin: { y: 0.52 },
                colors: ['#0D9488', '#FBBF24', '#F472B6', '#FFFFFF'],
                zIndex: 9999,
            });
        },
        prefersReducedMotion() ? 60 : 320,
    );
}

async function handleAdopt(): Promise<void> {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;
    errorMessage.value = '';

    try {
        const result = await hatchPet(petName.value);

        if (isUnmounted) {
            return;
        }

        if (result.success) {
            playCoin();
            emit('hatched', { welcomeCoins: result.welcome_coins });
            emit('update:open', false);

            return;
        }

        errorMessage.value = result.message || t('xpet.hatch.error_adopt');
    } catch (e: unknown) {
        if (!isUnmounted) {
            errorMessage.value =
                e instanceof Error ? e.message : t('xpet.hatch.error_adopt');
        }
    } finally {
        if (!isUnmounted) {
            isSubmitting.value = false;
        }
    }
}

function handleOpenChange(value: boolean): void {
    if (!value) {
        if (isSubmitting.value) {
            return;
        }

        clearTimers();
        emit('update:open', false);
        emit('dismiss');
    }
}

onBeforeUnmount(() => {
    isUnmounted = true;
    clearTimers();
});
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (val) => {
                if (!val) {
                    handleOpenChange(val);
                }
            }
        "
    >
        <DialogContent
            :show-close-button="!isSubmitting"
            class="w-[92vw] max-w-sm overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl sm:max-w-md"
        >
            <!-- Header -->
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-2xl bg-primary/15 text-primary shadow-xs"
                    >
                        <Sparkles class="size-5" />
                    </div>
                    <div class="text-left">
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{
                                isHatched
                                    ? $t('xpet.hatch.meet_title')
                                    : $t('xpet.hatch.title')
                            }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{
                                isHatched
                                    ? $t('xpet.hatch.meet_subtitle')
                                    : $t('xpet.hatch.subtitle')
                            }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Body -->
            <div
                class="relative flex min-h-[300px] flex-col items-center justify-center overflow-hidden p-6 text-center"
            >
                <!-- Ambient Warm Glow -->
                <div
                    class="pointer-events-none absolute size-56 rounded-full bg-amber-400/25 blur-3xl transition-transform duration-500"
                    :class="tapCount >= 2 ? 'scale-125' : 'scale-100'"
                />

                <!-- Hatch Burst Flash -->
                <div
                    v-if="isFlashing"
                    class="hatch-flash pointer-events-none absolute inset-0 z-30 bg-white"
                />

                <!-- Phase 1: Interactive 3-Tap Egg -->
                <HatchEggStage
                    v-if="!isHatched"
                    :current-egg-sprite="currentEggSprite"
                    :tap-count="tapCount"
                    :is-wobbling="isWobbling"
                    :is-flashing="isFlashing"
                    :egg-prompt="eggPrompt"
                    @tap="handleEggTap"
                />

                <!-- Phase 2: Meet Your Cat & Name It -->
                <HatchNamingStage
                    v-else
                    v-model:pet-name="petName"
                    :starter-skin="starterSkin"
                    :error-message="errorMessage"
                    @submit="handleAdopt"
                />
            </div>

            <!-- Footer -->
            <DialogFooter class="border-t border-border bg-muted/20 p-4">
                <Button
                    v-if="!isHatched"
                    type="button"
                    :disabled="isFlashing"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    @click="handleEggTap"
                >
                    <Sparkles class="mr-1.5 size-4" />
                    {{ $t('xpet.hatch.tap_button') }}
                </Button>
                <Button
                    v-else
                    type="button"
                    class="w-full rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="isSubmitting"
                    @click="handleAdopt"
                >
                    <Coins class="mr-1.5 size-4" />
                    {{
                        isSubmitting
                            ? $t('xpet.hatch.adopting')
                            : $t('xpet.hatch.adopt_button')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.hatch-flash {
    animation: hatchFlash 0.34s ease-out forwards;
}

@keyframes hatchFlash {
    0% {
        opacity: 0;
    }
    40% {
        opacity: 0.95;
    }
    100% {
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .hatch-flash {
        animation: none;
    }
}
</style>
