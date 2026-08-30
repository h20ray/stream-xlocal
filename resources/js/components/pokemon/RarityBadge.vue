<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        rarity?: string | null;
        size?: 'xs' | 'sm' | 'md' | 'lg';
        showText?: boolean;
        onlyIcon?: boolean;
    }>(),
    {
        rarity: '◊',
        size: 'md',
        showText: false,
        onlyIcon: false,
    },
);

const rarityLevel = computed(() => {
    if (!props.rarity) {
        return 1;
    }

    const r = props.rarity.trim();

    if (r === 'Crown Rare' || r.toLowerCase().includes('crown') || r === '10') {
        return 10;
    }

    if (r.toLowerCase().includes('special shining') || r === '9') {
        return 9;
    }

    if (r.toLowerCase().includes('shining') || r === '8') {
        return 8;
    }

    if (
        r === '☆☆☆' ||
        r === '3-star' ||
        r.toLowerCase().includes('immersive') ||
        r === '7'
    ) {
        return 7;
    }

    if (
        r === '☆☆' ||
        r === '2-star' ||
        r.toLowerCase().includes('super rare') ||
        r.toLowerCase().includes('special art') ||
        r === '6'
    ) {
        return 6;
    }

    if (
        r === '☆' ||
        r === '1-star' ||
        r.toLowerCase().includes('art rare') ||
        r === '5'
    ) {
        return 5;
    }

    if (
        r === '◊◊◊◊' ||
        r === '4-diamond' ||
        r.toLowerCase().includes('double rare') ||
        r.toLowerCase().includes('ultra') ||
        r === '4'
    ) {
        return 4;
    }

    if (
        r === '◊◊◊' ||
        r === '3-diamond' ||
        (r.toLowerCase().includes('rare') &&
            !r.toLowerCase().includes('super') &&
            !r.toLowerCase().includes('art')) ||
        r === '3'
    ) {
        return 3;
    }

    if (
        r === '◊◊' ||
        r === '2-diamond' ||
        r.toLowerCase().includes('uncommon') ||
        r === '2'
    ) {
        return 2;
    }

    if (
        r === '◊' ||
        r === '1-diamond' ||
        r.toLowerCase().includes('common') ||
        r === '1'
    ) {
        return 1;
    }

    return 1;
});

const isPromo = computed(() => {
    if (!props.rarity) {
        return false;
    }

    return props.rarity.toLowerCase().includes('promo');
});

const iconSrc = computed(() => `/icons/card-rarity/${rarityLevel.value}.png`);

const labelText = computed(() => {
    if (isPromo.value) {
        return 'Promo';
    }

    switch (rarityLevel.value) {
        case 10:
            return 'Crown Rare';
        case 9:
            return 'Special Shining Rare';
        case 8:
            return 'Shining Rare';
        case 7:
            return 'Immersive Rare';
        case 6:
            return 'Super Rare';
        case 5:
            return 'Art Rare';
        case 4:
            return 'Double Rare';
        case 3:
            return 'Rare';
        case 2:
            return 'Uncommon';
        case 1:
            return 'Common';
        default:
            return props.rarity || 'Common';
    }
});

const iconSizeClasses = computed(() => {
    switch (props.size) {
        case 'xs':
            return 'h-3 w-auto max-w-[48px]';
        case 'sm':
            return 'h-3.5 w-auto max-w-[56px]';
        case 'lg':
            return 'h-5 w-auto max-w-[80px]';
        default:
            return 'h-4 w-auto max-w-[64px]';
    }
});
</script>

<template>
    <div
        v-if="onlyIcon"
        class="inline-flex shrink-0 items-center justify-center"
    >
        <span
            v-if="isPromo"
            class="py-0.2 rounded bg-rose-900/80 px-1 text-[10px] font-bold text-rose-200 uppercase"
        >
            Promo
        </span>
        <img
            v-else
            :src="iconSrc"
            :alt="labelText"
            :title="labelText"
            class="inline-block object-contain drop-shadow-sm select-none"
            :class="iconSizeClasses"
            loading="lazy"
            decoding="async"
        />
    </div>

    <div
        v-else
        class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 font-bold tracking-tight shadow-sm backdrop-blur-md transition-all select-none"
        :class="{
            // Crown Rare
            'animate-pulse border-yellow-400/80 bg-gradient-to-r from-amber-500/20 via-yellow-400/30 to-amber-600/20 text-yellow-300 shadow-[0_0_15px_rgba(250,204,21,0.5)]':
                rarityLevel === 10,
            // Shining Rares
            'border-teal-300/80 bg-gradient-to-r from-cyan-500/20 via-teal-400/20 to-emerald-500/20 text-teal-200 shadow-[0_0_12px_rgba(45,212,191,0.4)]':
                rarityLevel === 8 || rarityLevel === 9,
            // Star 3 (Immersive)
            'border-fuchsia-400/80 bg-gradient-to-r from-fuchsia-600/30 via-indigo-500/30 to-cyan-400/30 text-fuchsia-200 shadow-[0_0_12px_rgba(217,70,239,0.4)]':
                rarityLevel === 7,
            // Star 2 (Super Rare)
            'border-amber-300/80 bg-gradient-to-r from-amber-500/20 via-rose-500/20 to-purple-500/20 text-amber-200 shadow-[0_0_10px_rgba(251,191,36,0.3)]':
                rarityLevel === 6,
            // Star 1 (Art Rare)
            'border-sky-300/80 bg-gradient-to-r from-sky-500/20 to-indigo-500/20 text-sky-200 shadow-[0_0_8px_rgba(56,189,248,0.3)]':
                rarityLevel === 5,
            // Diamond 4 (Double Rare / ex)
            'border-indigo-400/80 bg-indigo-950/60 text-indigo-200 shadow-[0_0_8px_rgba(129,140,248,0.3)]':
                rarityLevel === 4,
            // Diamond 3 (Rare)
            'border-cyan-400/80 bg-cyan-950/60 text-cyan-200':
                rarityLevel === 3,
            // Diamond 2 (Uncommon)
            'border-slate-400/60 bg-slate-900/60 text-slate-200':
                rarityLevel === 2,
            // Diamond 1 (Common)
            'border-zinc-500/40 bg-zinc-900/60 text-zinc-300':
                rarityLevel === 1 && !isPromo,
            // Promo
            'border-rose-400/80 bg-rose-950/60 text-rose-200': isPromo,
            // Sizing
            'px-1.5 py-0 text-[10px]': size === 'xs',
            'px-2 py-0.5 text-xs': size === 'sm',
            'px-2.5 py-1 text-sm': size === 'md',
            'px-3.5 py-1.5 text-base': size === 'lg',
        }"
    >
        <span
            v-if="isPromo"
            class="text-[10px] font-bold tracking-wider text-rose-300 uppercase"
        >
            PROMO
        </span>
        <img
            v-else
            :src="iconSrc"
            :alt="labelText"
            class="inline-block object-contain select-none"
            :class="iconSizeClasses"
            loading="lazy"
            decoding="async"
        />

        <span v-if="showText" class="tracking-wider uppercase">
            {{ labelText }}
        </span>
    </div>
</template>
