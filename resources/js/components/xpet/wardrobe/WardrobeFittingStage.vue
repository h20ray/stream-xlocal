<script setup lang="ts">
import { computed } from 'vue';
import {
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';

withDefaults(
    defineProps<{
        skin?: string;
        hat?: string | null;
        emote?: string | null;
        name?: string;
        honorTitle?: string | null;
        rarity?: string;
        rarityColor?: string;
    }>(),
    {
        skin: 'Cat',
        hat: null,
        emote: null,
        name: 'xPet',
        honorTitle: null,
        rarity: 'common',
        rarityColor: '#0D9488',
    },
);

const FITTING_PET_SIZE = 140;

const pedestalOverlapPx = computed(() => {
    return Math.round(
        (FITTING_PET_SIZE * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE + 4,
    );
});

const pedestalWidthPx = computed(() => {
    return Math.max(190, Math.round(FITTING_PET_SIZE * 1.35));
});
</script>

<template>
    <div
        class="flex flex-col items-center justify-between rounded-3xl border border-border/80 bg-card/60 p-5 shadow-xs md:sticky md:top-0 md:col-span-5 md:self-start"
    >
        <!-- Stage Header Hierarchy -->
        <div class="flex w-full items-center justify-between">
            <span
                class="text-[10px] font-black tracking-wider text-muted-foreground uppercase"
            >
                {{ $t('xpet.wardrobe.current_companion') }}
            </span>
            <span
                class="rounded-full border px-2.5 py-0.5 text-[10px] font-black tracking-wider uppercase"
                :style="{
                    color: rarityColor,
                    borderColor: `${rarityColor}40`,
                    backgroundColor: `${rarityColor}15`,
                }"
            >
                {{ $t(`xpet.dex.rarity_${rarity}`) }}
            </span>
        </div>

        <!-- Avatar Fitting Stage & Attached Name Pedestal Box -->
        <div
            class="relative my-4 flex w-full flex-col items-center justify-center"
        >
            <!-- Soft Ambient Glow -->
            <div
                class="pointer-events-none absolute size-36 rounded-full opacity-20 blur-2xl transition-all duration-500"
                :style="{ backgroundColor: rarityColor }"
            />

            <!-- Companion Sprite on TOP LAYER (z-20) -->
            <div
                class="pointer-events-auto relative z-20 flex items-center justify-center"
                :style="{
                    marginBottom: `-${pedestalOverlapPx}px`,
                }"
            >
                <XPet
                    :skin="skin"
                    :hat="hat"
                    :emote="emote"
                    :size="FITTING_PET_SIZE"
                    :bob="true"
                    :interactive="true"
                />
            </div>

            <!-- Attached Name Pedestal Box (z-10) -->
            <div
                class="relative z-10 flex flex-col items-center justify-center rounded-2xl border px-5 py-2.5 text-center shadow-md"
                :style="{
                    width: `${pedestalWidthPx}px`,
                    maxWidth: '92%',
                    borderColor: `${rarityColor}45`,
                    backgroundColor: `${rarityColor}18`,
                }"
            >
                <h4
                    class="truncate text-sm font-black tracking-tight"
                    :style="{ color: rarityColor }"
                >
                    {{ name }}
                </h4>
                <p
                    v-if="honorTitle"
                    class="mt-0.5 truncate text-[11px] font-bold text-muted-foreground"
                >
                    {{ honorTitle }}
                </p>
            </div>
        </div>
    </div>
</template>
