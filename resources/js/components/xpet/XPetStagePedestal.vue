<script setup lang="ts">
import { computed, ref, useSlots } from 'vue';
import {
    QUALITY_COLORS,
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';

const slots = useSlots();

const props = withDefaults(
    defineProps<{
        skin?: string;
        hat?: string | null;
        emote?: string | null;
        size?: number;
        rarity?: string;
        rarityColor?: string;
        animated?: boolean;
        interactive?: boolean;
        label?: string | null;
        sublabel?: string | null;
    }>(),
    {
        skin: 'Cat',
        hat: null,
        emote: null,
        size: 140,
        rarity: 'common',
        rarityColor: undefined,
        animated: true,
        interactive: true,
        label: null,
        sublabel: null,
    },
);

const emit = defineEmits<{
    (e: 'tap', event?: PointerEvent | KeyboardEvent): void;
}>();

const petRef = ref<InstanceType<typeof XPet> | null>(null);

const activeColor = computed(() => {
    if (props.rarityColor) {
        return props.rarityColor;
    }

    return (
        QUALITY_COLORS[(props.rarity ?? 'common').toLowerCase()] || '#0D9488'
    );
});

const pedestalOverlapPx = computed(() => {
    return Math.round(
        (props.size * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE,
    );
});

const hasNameplate = computed(() =>
    Boolean(props.label || props.sublabel || slots.pedestal),
);

const pedestalWidthPx = computed(() => {
    return Math.max(150, Math.round(props.size * 1.32));
});

const glowSizePx = computed(() => {
    return Math.round(props.size * 1.05);
});

defineExpose({
    petRef,
    triggerTap: (side: 'left' | 'right' | null = null, withReaction = false) =>
        petRef.value?.triggerTap(side, withReaction),
    spawnPopup: (text: string, variant?: XPetPopupVariant) =>
        petRef.value?.spawnPopup(text, variant),
    spawnParticle: (payload: {
        type: 'emoji' | 'chat';
        src?: string;
        text?: string;
    }) => petRef.value?.spawnParticle(payload),
});
</script>

<template>
    <div class="relative flex flex-col items-center justify-center select-none">
        <!-- Soft Ambient Rarity Aura -->
        <div
            class="pointer-events-none absolute rounded-full blur-2xl transition-all duration-500"
            :class="animated ? 'opacity-25' : 'opacity-15'"
            :style="{
                width: `${glowSizePx}px`,
                height: `${glowSizePx}px`,
                backgroundColor: activeColor,
            }"
        />

        <!-- Companion Sprite on Top Layer (z-20) -->
        <div
            class="pointer-events-auto relative z-20 flex items-center justify-center"
            :style="{
                marginBottom: `-${pedestalOverlapPx}px`,
            }"
        >
            <XPet
                ref="petRef"
                :skin="skin"
                :hat="hat"
                :emote="emote"
                :size="size"
                :bob="animated"
                :interactive="interactive"
                @tap="(e) => emit('tap', e)"
            />
        </div>

        <!-- Glowing Neon Floor Pad Directly Under Paws (z-10) -->
        <div
            class="pointer-events-none relative z-10 h-5 rounded-[100%] border transition-colors duration-300"
            :style="{
                width: `${Math.round(size * 0.92)}px`,
                borderColor: `color-mix(in srgb, ${activeColor} 45%, transparent)`,
                background: `radial-gradient(ellipse at center, color-mix(in srgb, ${activeColor} 28%, transparent) 0%, color-mix(in srgb, ${activeColor} 8%, transparent) 62%, transparent 100%)`,
                boxShadow: `0 0 18px color-mix(in srgb, ${activeColor} 28%, transparent)`,
            }"
        />

        <!-- Optional Nameplate Pill Cleanly Below Floor Pad -->
        <div
            v-if="hasNameplate"
            class="relative z-10 mt-2.5 flex flex-col items-center justify-center rounded-2xl border px-4 py-1.5 text-center shadow-md backdrop-blur-md transition-colors duration-300"
            :style="{
                width: `${pedestalWidthPx}px`,
                maxWidth: '94%',
                borderColor: `color-mix(in srgb, ${activeColor} 32%, transparent)`,
                backgroundColor: `color-mix(in srgb, ${activeColor} 10%, rgba(9, 9, 11, 0.72))`,
            }"
        >
            <slot name="pedestal">
                <h4
                    v-if="label"
                    class="max-w-full truncate text-sm font-black tracking-tight"
                    :style="{ color: activeColor }"
                >
                    {{ label }}
                </h4>
                <p
                    v-if="sublabel"
                    class="mt-0.5 max-w-full truncate text-[11px] font-bold text-muted-foreground"
                >
                    {{ sublabel }}
                </p>
            </slot>
        </div>
    </div>
</template>
