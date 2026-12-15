<script setup lang="ts">
import { ArrowRight, Coins, Zap } from '@lucide/vue';
import XPetStagePedestal from '@/components/xpet/XPetStagePedestal.vue';

export type EvolutionCeremonyPhase = 'surge' | 'flash' | 'revealed';

defineProps<{
    phase: EvolutionCeremonyPhase;
    activeColor: string;
    newSkin: string;
    resolvedRarity: string;
    skinDisplayName: string;
    fromStageLabel: string;
    newStageLabel: string;
    coinsAwarded: number;
    expAwarded: number;
}>();
</script>

<template>
    <div
        class="relative flex min-h-[320px] flex-col items-center justify-center overflow-hidden p-6 text-center"
    >
        <!-- Rotating Golden/Rarity Light Rays (Stage 3) -->
        <div
            v-if="phase === 'revealed'"
            class="evo-rays pointer-events-none absolute size-[420px] opacity-25"
            :style="{
                background: `repeating-conic-gradient(from 0deg, ${activeColor} 0deg 12deg, transparent 12deg 28deg)`,
            }"
        />

        <!-- Ambient Aura -->
        <div
            class="pointer-events-none absolute size-64 rounded-full blur-3xl transition-all duration-700"
            :class="
                phase === 'surge'
                    ? 'scale-110 opacity-45'
                    : 'scale-100 opacity-30'
            "
            :style="{ backgroundColor: activeColor }"
        />

        <!-- Stage 1: Aura Surge + Vibrating Silhouette -->
        <div
            v-if="phase === 'surge'"
            class="relative z-10 flex flex-col items-center justify-center gap-4"
        >
            <div class="relative flex size-40 items-center justify-center">
                <div
                    class="evo-ring absolute inset-0 rounded-full border-2 opacity-60"
                    :style="{ borderColor: activeColor }"
                />
                <div
                    class="evo-ring-delayed absolute inset-3 rounded-full border-2 opacity-40"
                    :style="{ borderColor: activeColor }"
                />
                <img
                    :src="`/images/xpet/skins/${(newSkin || 'Cat').replace(/\.+$/, '')}/left.png`"
                    alt=""
                    class="evo-silhouette size-28 object-contain"
                />
            </div>
            <p
                class="text-xs font-extrabold tracking-wide text-foreground uppercase motion-safe:animate-pulse"
            >
                {{ $t('xpet.evolution.evolving') }}
            </p>
        </div>

        <!-- Stage 2: Blinding Radial Flash -->
        <div
            v-else-if="phase === 'flash'"
            class="evo-flash pointer-events-none absolute inset-0 z-30"
            :style="{
                background: `radial-gradient(circle, #ffffff 0%, ${activeColor}cc 55%, transparent 100%)`,
            }"
        />

        <!-- Stage 3: Evolved Companion Reveal -->
        <div
            v-else
            class="evo-reveal relative z-10 flex w-full flex-col items-center"
        >
            <!-- Stage Transition Pill -->
            <div
                class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-border/80 bg-background/85 px-3 py-1 text-[11px] font-extrabold shadow-xs backdrop-blur-sm"
            >
                <span class="text-muted-foreground">
                    {{ fromStageLabel }}
                </span>
                <ArrowRight class="size-3.5 text-muted-foreground" />
                <span :style="{ color: activeColor }">
                    {{ newStageLabel }}
                </span>
            </div>

            <!-- Evolved Cat on Shared Pedestal -->
            <XPetStagePedestal
                :skin="newSkin"
                :size="155"
                :rarity="resolvedRarity"
                :animated="true"
                :interactive="true"
                :label="skinDisplayName"
                :sublabel="newStageLabel"
            />

            <!-- Bonus Rewards Badges -->
            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                <span
                    v-if="coinsAwarded > 0"
                    class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/35 bg-amber-500/15 px-3 py-1 text-xs font-black text-amber-600 dark:text-amber-400"
                >
                    <Coins class="size-3.5" />
                    {{
                        $t('xpet.evolution.coins_bonus', {
                            amount: coinsAwarded,
                        })
                    }}
                </span>
                <span
                    v-if="expAwarded > 0"
                    class="inline-flex items-center gap-1.5 rounded-full border border-primary/35 bg-primary/15 px-3 py-1 text-xs font-black text-primary"
                >
                    <Zap class="size-3.5" />
                    {{
                        $t('xpet.evolution.exp_bonus', {
                            amount: expAwarded,
                        })
                    }}
                </span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.evo-silhouette {
    filter: brightness(0) invert(1)
        drop-shadow(0 0 18px rgba(255, 255, 255, 0.85));
    animation: evoVibrate 0.14s ease-in-out infinite alternate;
}

.evo-ring {
    animation: evoPulseRing 0.9s ease-out infinite;
}

.evo-ring-delayed {
    animation: evoPulseRing 0.9s ease-out 0.35s infinite;
}

.evo-flash {
    animation: evoFlashBurst 0.36s ease-out forwards;
}

.evo-rays {
    animation: evoSpinSlow 18s linear infinite;
}

.evo-reveal {
    animation: evoSpringIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

@keyframes evoVibrate {
    0% {
        transform: translate(-2px, 1px) scale(0.96);
    }
    100% {
        transform: translate(2px, -1px) scale(1.06);
    }
}

@keyframes evoPulseRing {
    0% {
        transform: scale(0.7);
        opacity: 0.85;
    }
    100% {
        transform: scale(1.45);
        opacity: 0;
    }
}

@keyframes evoFlashBurst {
    0% {
        opacity: 0.2;
        transform: scale(0.6);
    }
    45% {
        opacity: 1;
        transform: scale(1.2);
    }
    100% {
        opacity: 0;
        transform: scale(1.5);
    }
}

@keyframes evoSpinSlow {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

@keyframes evoSpringIn {
    0% {
        opacity: 0;
        transform: scale(0.65) translateY(16px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@media (prefers-reduced-motion: reduce) {
    .evo-silhouette,
    .evo-ring,
    .evo-ring-delayed,
    .evo-flash,
    .evo-rays,
    .evo-reveal {
        animation: none;
    }
}
</style>
