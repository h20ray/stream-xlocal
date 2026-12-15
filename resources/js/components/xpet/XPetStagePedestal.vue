<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    QUALITY_COLORS,
    SPRITE_BASELINE_OFFSET,
    SPRITE_SOURCE_SIZE,
} from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import type { XPetPopupVariant } from '@/composables/xpet/useXPetParticles';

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
        (props.size * SPRITE_BASELINE_OFFSET) / SPRITE_SOURCE_SIZE + 4,
    );
});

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

        <!-- Attached Pedestal Base (z-10) -->
        <div
            class="relative z-10 flex flex-col items-center justify-center rounded-2xl border px-4 py-2 text-center shadow-md backdrop-blur-xs transition-colors duration-300"
            :style="{
                width: `${pedestalWidthPx}px`,
                maxWidth: '94%',
                borderColor: `color-mix(in srgb, ${activeColor} 27%, transparent)`,
                backgroundColor: `color-mix(in srgb, ${activeColor} 9%, transparent)`,
            }"
        >
            <slot name="pedestal">
                <template v-if="label || sublabel">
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
                </template>
                <div
                    v-else
                    class="h-2.5 w-3/4 rounded-full opacity-50"
                    :style="{
                        background: `radial-gradient(ellipse at center, color-mix(in srgb, ${activeColor} 40%, transparent) 0%, transparent 72%)`,
                    }"
                />
            </slot>
        </div>
    </div>
</template>
