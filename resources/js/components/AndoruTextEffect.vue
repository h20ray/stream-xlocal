<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { applyAndoruInkTokens } from '@/lib/andoruColorSystem';
import { ANDORU_TEXT_EFFECTS_BY_ID } from '@/lib/andoruTextFxCatalog';
import type { AndoruTextEffectOption } from '@/lib/andoruTextFxCatalog';

interface Props {
    text: string;
    effect?: string | null;
    trigger?: 'hover' | 'click' | 'always' | 'disabled';
    customClass?: string;
    /** Optional seed color (HEX/RGB/HSL). When provided, applies the andoru ink
     * tokens to this component's own stage so effects use the station brand
     * color instead of the CSS fallback (which is pink/purple). */
    seedColor?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
    effect: 'aurora',
    trigger: 'hover',
    customClass: '',
    seedColor: null,
});

const stageRef = ref<HTMLElement | null>(null);

function applyTokens(): void {
    if (stageRef.value && props.seedColor && props.seedColor.trim() !== '') {
        applyAndoruInkTokens(stageRef.value, props.seedColor);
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
const isHoverActive = ref(false);
let fallbackTimer: ReturnType<typeof setTimeout> | null = null;

const CIPHER_GLYPHS = '!@#$%^&*()_+-=[]{}|;:,.<>?/~`▒▓░§ΔΞ01';
const decodedDisplayText = ref(props.text);
const isDecoderFullyResolved = ref(true);
let decoderInterval: ReturnType<typeof setInterval> | null = null;
let decoderTimeout: ReturnType<typeof setTimeout> | null = null;

function stopDecoderEffect(): void {
    if (decoderInterval) {
        clearInterval(decoderInterval);
        decoderInterval = null;
    }

    if (decoderTimeout) {
        clearTimeout(decoderTimeout);
        decoderTimeout = null;
    }

    decodedDisplayText.value = props.text;
    isDecoderFullyResolved.value = true;
}

function runDecoderEffect(): void {
    stopDecoderEffect();

    const targetText = props.text || '';

    if (!targetText) {
        return;
    }

    const length = targetText.length;
    let frame = 0;
    isDecoderFullyResolved.value = false;

    decoderInterval = setInterval(() => {
        frame++;
        const resolvedCount = Math.floor(frame / 2);

        if (resolvedCount >= length) {
            decodedDisplayText.value = targetText;
            isDecoderFullyResolved.value = true;

            if (decoderInterval) {
                clearInterval(decoderInterval);
                decoderInterval = null;
            }

            // Rest on completed crisp text for 4 seconds before next cipher decode cycle
            decoderTimeout = setTimeout(() => {
                if (
                    isActiveState.value &&
                    activeEffectOption.value?.renderType === 'decoder'
                ) {
                    runDecoderEffect();
                }
            }, 4000);

            return;
        }

        let currentStr = '';

        for (let i = 0; i < length; i++) {
            if (targetText[i] === ' ') {
                currentStr += ' ';
            } else if (i < resolvedCount) {
                currentStr += targetText[i];
            } else {
                const randomGlyph =
                    CIPHER_GLYPHS[
                        Math.floor(Math.random() * CIPHER_GLYPHS.length)
                    ];
                currentStr += randomGlyph;
            }
        }

        decodedDisplayText.value = currentStr;
    }, 60);
}

const activeEffectOption = computed<AndoruTextEffectOption | null>(() => {
    if (!props.effect || props.effect === 'none') {
        return null;
    }

    return ANDORU_TEXT_EFFECTS_BY_ID.get(props.effect) ?? null;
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

const animKey = ref(0);
const completedLettersSet = new Set<number>();

const handleMouseEnter = () => {
    if (props.trigger === 'disabled') {
        return;
    }

    isMouseOver.value = true;
    completedLettersSet.clear();

    if (stageRef.value) {
        const pausedLetters =
            stageRef.value.querySelectorAll('.is-paused-letter');
        pausedLetters.forEach((el) => el.classList.remove('is-paused-letter'));
    }

    if (props.trigger === 'hover') {
        animKey.value++;
        isHoverActive.value = true;

        if (fallbackTimer) {
            clearTimeout(fallbackTimer);
        }
    }
};

const handleMouseLeave = () => {
    if (props.trigger === 'disabled') {
        return;
    }

    isMouseOver.value = false;

    if (props.trigger === 'hover') {
        if (completedLettersSet.size >= letters.value.length) {
            isHoverActive.value = false;
        } else {
            if (fallbackTimer) {
                clearTimeout(fallbackTimer);
            }

            fallbackTimer = setTimeout(() => {
                if (!isMouseOver.value) {
                    isHoverActive.value = false;
                }
            }, 5000);
        }
    }
};

const handleClick = () => {
    if (props.trigger === 'click') {
        isClickedActive.value = !isClickedActive.value;
    }
};

const handleAnimationIteration = (e: AnimationEvent) => {
    const target = e.target as HTMLElement;

    if (props.trigger === 'hover' && !isMouseOver.value) {
        if (activeEffectOption.value?.renderType === 'letters') {
            if (
                target &&
                target.style &&
                target.style.getPropertyValue('--i')
            ) {
                const letterIdx = parseInt(
                    target.style.getPropertyValue('--i'),
                    10,
                );

                if (!isNaN(letterIdx)) {
                    completedLettersSet.add(letterIdx);
                    target.classList.add('is-paused-letter');
                }
            }

            if (completedLettersSet.size >= letters.value.length) {
                isHoverActive.value = false;

                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                }
            }
        } else {
            isHoverActive.value = false;

            if (fallbackTimer) {
                clearTimeout(fallbackTimer);
            }
        }
    }
};

const handleAnimationEnd = (e: AnimationEvent) => {
    const target = e.target as HTMLElement;

    if (props.trigger === 'hover' && !isMouseOver.value) {
        if (activeEffectOption.value?.renderType === 'letters') {
            if (
                target &&
                target.style &&
                target.style.getPropertyValue('--i')
            ) {
                const letterIdx = parseInt(
                    target.style.getPropertyValue('--i'),
                    10,
                );

                if (!isNaN(letterIdx)) {
                    completedLettersSet.add(letterIdx);
                    target.classList.add('is-paused-letter');
                }
            }

            if (completedLettersSet.size >= letters.value.length) {
                isHoverActive.value = false;

                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                }
            }
        } else {
            isHoverActive.value = false;

            if (fallbackTimer) {
                clearTimeout(fallbackTimer);
            }
        }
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

    return isClickedActive.value || isHoverActive.value;
});

watch(
    () => [
        isActiveState.value,
        props.text,
        activeEffectOption.value?.renderType,
    ],
    ([active, , renderType]) => {
        if (active && renderType === 'decoder') {
            runDecoderEffect();
        } else {
            stopDecoderEffect();
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    stopDecoderEffect();
});
</script>

<template>
    <span
        ref="stageRef"
        class="andoru-fx-stage relative inline-flex items-center"
        :class="[triggerClass, customClass, { 'is-active': isActiveState }]"
        @mouseenter="handleMouseEnter"
        @mouseleave="handleMouseLeave"
        @click="handleClick"
        @animationiteration="handleAnimationIteration"
        @animationend="handleAnimationEnd"
    >
        <!-- Persistent Prefix Slot (e.g. Icon/Badge on Left) -->
        <span
            v-if="$slots.prefix"
            class="mr-1.5 inline-flex shrink-0 items-center self-center"
        >
            <slot name="prefix" />
        </span>

        <!-- Grid Stack Container for Rest & Active Layers -->
        <span class="inline-grid items-center overflow-visible align-middle">
            <!-- Native Rest Text Layer (500ms smooth crossfade out) -->
            <span
                class="andoru-fx-rest-layer col-start-1 row-start-1 whitespace-nowrap transition-opacity duration-500 ease-in-out"
                :class="[
                    isActiveState
                        ? 'pointer-events-none opacity-0'
                        : 'opacity-100',
                ]"
            >
                {{ text }}
            </span>

            <!-- SFX Effect Layer (500ms smooth crossfade in) -->
            <span
                v-if="activeEffectOption"
                v-show="isActiveState"
                class="andoru-fx-active-layer col-start-1 row-start-1 inline-flex items-center overflow-visible whitespace-nowrap transition-opacity duration-500 ease-in-out"
                :class="[
                    isActiveState
                        ? 'opacity-100'
                        : 'pointer-events-none hidden opacity-0',
                ]"
            >
                <!-- Standard text effect -->
                <span
                    v-if="activeEffectOption.renderType === 'standard'"
                    :class="effectClass"
                >
                    <span
                        v-if="activeEffectOption.id === 'typewriter'"
                        class="fx-typewriter-inner"
                    >
                        {{ text }}
                    </span>
                    <template v-else>
                        {{ text }}
                    </template>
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
                        :key="`${animKey}-${index}`"
                        aria-hidden="true"
                        :style="{ '--i': index }"
                        :data-char="char"
                        class="whitespace-pre"
                    >
                        {{ char }}
                    </span>
                </span>

                <!-- Decoder effect -->
                <span
                    v-else-if="activeEffectOption.renderType === 'decoder'"
                    :class="[
                        effectClass,
                        { 'is-decoded': isDecoderFullyResolved },
                    ]"
                    role="img"
                    :aria-label="text"
                >
                    {{ decodedDisplayText }}
                </span>

                <!-- SVG outline effect -->
                <svg
                    v-else-if="activeEffectOption.renderType === 'svg'"
                    class="fx-contour h-7 w-auto overflow-visible"
                    viewBox="0 0 200 40"
                    role="img"
                    :aria-label="text"
                >
                    <text
                        x="50%"
                        y="50%"
                        dominant-baseline="central"
                        text-anchor="middle"
                        class="font-mono text-sm font-semibold"
                    >
                        {{ text }}
                    </text>
                </svg>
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
