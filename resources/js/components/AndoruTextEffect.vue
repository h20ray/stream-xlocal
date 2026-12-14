<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useAnimationVisibility } from '@/composables/useAnimationVisibility';
import { applyAndoruInkTokens } from '@/lib/andoruColorSystem';
import { resolveAndoruTextEffect } from '@/lib/andoruTextFxCatalog';
import type { AndoruTextEffectOption } from '@/lib/andoruTextFxCatalog';

interface Props {
    text: string;
    effect?: string | null;
    trigger?: 'hover' | 'click' | 'always' | 'disabled';
    customClass?: string;
    /** Optional seed color (HEX/RGB/HSL). When provided, applies the andoru ink
     * tokens to this component's own stage so effects use the station brand
     * color instead of the CSS fallback. */
    seedColor?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
    effect: 'aurora',
    trigger: 'hover',
    customClass: '',
    seedColor: null,
});

const ANDORU_INK_PROPS = [
    '--andoru-ink-dark',
    '--andoru-ink-light',
    '--andoru-ink-2-dark',
    '--andoru-ink-2-light',
    '--andoru-ink-3-dark',
    '--andoru-ink-3-light',
    '--andoru-ink-4-dark',
    '--andoru-ink-4-light',
    '--andoru-ink-5-dark',
    '--andoru-ink-5-light',
    '--andoru-ink-glow-dark',
    '--andoru-ink-glow-light',
] as const;

const stageRef = ref<HTMLElement | null>(null);
const { isVisible } = useAnimationVisibility(stageRef);

function applyTokens(): void {
    const el = stageRef.value;

    if (!el) {
        return;
    }

    if (props.seedColor && props.seedColor.trim() !== '') {
        applyAndoruInkTokens(el, props.seedColor);
    } else {
        for (const prop of ANDORU_INK_PROPS) {
            el.style.removeProperty(prop);
        }
    }
}

onMounted(() => {
    applyTokens();
});

watch(
    () => props.seedColor,
    () => {
        applyTokens();
    },
);

const isClickedActive = ref(false);
const isMouseOver = ref(false);

const activeEffectOption = computed<AndoruTextEffectOption | null>(() => {
    return resolveAndoruTextEffect(props.effect);
});

const effectClass = computed(() => {
    if (!activeEffectOption.value) {
        return '';
    }

    return `fx-${activeEffectOption.value.id}`;
});

const triggerClass = computed(() => {
    if (!activeEffectOption.value) {
        return '';
    }

    return `andoru-fx-trigger-${props.trigger}`;
});

const letters = computed(() => {
    return (props.text || '').split('');
});

const handleMouseEnter = (): void => {
    if (props.trigger === 'disabled') {
        return;
    }

    isMouseOver.value = true;
};

const handleMouseLeave = (): void => {
    if (props.trigger === 'disabled') {
        return;
    }

    isMouseOver.value = false;
};

const handleClick = (): void => {
    if (props.trigger === 'click') {
        isClickedActive.value = !isClickedActive.value;
    }
};

const isActiveState = computed(() => {
    if (!activeEffectOption.value) {
        return false;
    }

    if (props.trigger === 'disabled') {
        return false;
    }

    if (props.trigger === 'always') {
        return true;
    }

    if (props.trigger === 'hover') {
        return isMouseOver.value;
    }

    return isClickedActive.value;
});

const isAnimationPaused = computed(() => {
    return !isActiveState.value || !isVisible.value;
});
</script>

<template>
    <span
        ref="stageRef"
        class="andoru-fx-stage relative inline-flex max-w-full min-w-0 items-center"
        :class="[
            triggerClass,
            customClass,
            {
                'is-active': isActiveState,
                'andoru-fx-paused': isAnimationPaused,
            },
        ]"
        @mouseenter="handleMouseEnter"
        @mouseleave="handleMouseLeave"
        @click="handleClick"
    >
        <!-- Persistent Prefix Slot (e.g. Icon/Badge on Left) -->
        <span
            v-if="$slots.prefix"
            class="mr-1.5 inline-flex shrink-0 items-center self-center"
        >
            <slot name="prefix" />
        </span>

        <!-- Grid Stack Container for Rest & Active Layers -->
        <span
            class="inline-grid max-w-full min-w-0 items-center overflow-visible align-middle"
        >
            <!-- Native Rest Text Layer (500ms smooth crossfade out) -->
            <span
                class="andoru-fx-rest-layer col-start-1 row-start-1 max-w-full min-w-0 whitespace-nowrap transition-opacity duration-500 ease-in-out"
                :class="[
                    isActiveState
                        ? 'pointer-events-none opacity-0'
                        : 'opacity-100',
                ]"
            >
                {{ text }}
            </span>

            <!-- SFX Effect Layer (500ms smooth crossfade in; paused when inactive or offscreen) -->
            <span
                v-if="activeEffectOption"
                class="andoru-fx-active-layer col-start-1 row-start-1 inline-flex max-w-full min-w-0 items-center overflow-visible whitespace-nowrap transition-opacity duration-500 ease-in-out"
                :class="[
                    isActiveState
                        ? 'opacity-100'
                        : 'pointer-events-none opacity-0',
                ]"
            >
                <!-- Standard text effect -->
                <span
                    v-if="activeEffectOption.renderType === 'standard'"
                    :class="effectClass"
                >
                    {{ text }}
                </span>

                <!-- Data-text pseudo element effect -->
                <span
                    v-else-if="activeEffectOption.renderType === 'data-text'"
                    :class="effectClass"
                    :data-text="text"
                >
                    {{ text }}
                </span>

                <!-- Letter-split effect -->
                <span
                    v-else-if="activeEffectOption.renderType === 'letters'"
                    :class="[effectClass, 'inline-flex items-center']"
                    role="img"
                    :aria-label="text"
                >
                    <span
                        v-for="(char, index) in letters"
                        :key="index"
                        aria-hidden="true"
                        :style="{ '--i': index, '--i-mod': index % 8 }"
                        :data-char="char"
                        class="whitespace-pre"
                    >
                        {{ char }}
                    </span>
                </span>
            </span>
        </span>

        <!-- Persistent Suffix Slot (e.g. Icon/Badge on Right) -->
        <span
            v-if="$slots.suffix"
            class="ml-1.5 inline-flex shrink-0 items-center self-center"
        >
            <slot name="suffix" />
        </span>
    </span>
</template>
