<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertCircle, BadgeCheck, Gem } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { useStationTitleEffect } from '@/composables/useStationTitleEffect';
import type { PlayerState } from '@/composables/useXLocalPlayer';
import {
    applyAndoruInkTokens,
    resolveStationSeedColor,
} from '@/lib/andoruColorSystem';
import { getPublicStationUrl } from '@/lib/stationUrl';

interface Props {
    state: PlayerState;
    barTransition: {
        layerA: { value: string | null };
        layerB: { value: string | null };
        activeLayer: { value: 'a' | 'b' };
        isTransitioning: { value: boolean };
    };
    crossFadeDuration: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'clickBar'): void;
    (e: 'artworkError'): void;
}>();

const containerRef = ref<HTMLElement | null>(null);

const stationUrl = computed(() =>
    props.state.station ? getPublicStationUrl(props.state.station) : '#',
);

const metadataKey = computed(
    () =>
        `title:${props.state.metadata.title ?? ''}:${
            props.state.metadata.artist ?? ''
        }`,
);

const isStationVerified = computed(() => {
    return Boolean(
        props.state.station?.isVerified || props.state.station?.is_verified,
    );
});

const isStationPremium = computed(() => {
    return Boolean(
        props.state.station?.isPremium || props.state.station?.is_premium,
    );
});

function updateStationColor() {
    if (props.state.station && containerRef.value) {
        const seedColor = resolveStationSeedColor(props.state.station);
        applyAndoruInkTokens(containerRef.value, seedColor);
    }
}

onMounted(() => {
    updateStationColor();
});

watch(
    () => props.state.station,
    () => {
        updateStationColor();
    },
    { deep: true },
);

const { titleEffect, titleEffectTrigger } = useStationTitleEffect(
    () => props.state.station,
    () => isStationPremium.value,
    () => props.state.isPlaying,
);
</script>

<template>
    <div
        ref="containerRef"
        class="flex min-w-0 flex-1 items-center gap-3 select-none"
        :class="{
            'cursor-pointer transition-opacity hover:opacity-85':
                props.state.station?.lyricsEnabled ||
                props.state.station?.supportsRequests,
        }"
        @click="emit('clickBar')"
    >
        <div
            class="relative size-10 shrink-0 overflow-hidden rounded-md bg-muted shadow-xs ring-1 ring-black/10 dark:ring-white/15"
        >
            <!-- Layer A -->
            <img
                v-if="props.barTransition.layerA.value"
                :src="props.barTransition.layerA.value"
                :alt="props.state.station?.name ?? ''"
                class="absolute inset-0 size-full object-cover"
                :style="{
                    opacity:
                        props.barTransition.activeLayer.value === 'a' ? 1 : 0,
                    transition: `opacity ${props.barTransition.isTransitioning.value ? props.crossFadeDuration : '0ms'} ease-in-out`,
                    willChange: 'opacity',
                }"
                aria-hidden="true"
                @error="emit('artworkError')"
            />
            <!-- Layer B -->
            <img
                v-if="props.barTransition.layerB.value"
                :src="props.barTransition.layerB.value"
                :alt="props.state.station?.name ?? ''"
                class="absolute inset-0 size-full object-cover"
                :style="{
                    opacity:
                        props.barTransition.activeLayer.value === 'b' ? 1 : 0,
                    transition: `opacity ${props.barTransition.isTransitioning.value ? props.crossFadeDuration : '0ms'} ease-in-out`,
                    willChange: 'opacity',
                }"
                aria-hidden="true"
                @error="emit('artworkError')"
            />
            <!-- Placeholder icon -->
            <div
                v-if="
                    !props.barTransition.layerA.value &&
                    !props.barTransition.layerB.value
                "
                class="flex size-full items-center justify-center overflow-hidden"
            >
                <StationPlaceholderIcon variant="player" />
            </div>
        </div>

        <!-- Track info / error -->
        <div
            class="flex min-w-0 flex-1 flex-col justify-center gap-0.5 overflow-visible"
        >
            <div
                class="flex max-w-full min-w-0 items-center gap-1.5 overflow-visible"
            >
                <!-- With text effect: padded container so glow and embers fit unclipped -->
                <Link
                    v-if="titleEffect"
                    :href="stationUrl"
                    class="-mx-1.5 -my-2 max-w-full min-w-0 overflow-visible px-1.5 py-2 text-sm font-semibold text-foreground no-underline"
                    :title="props.state.station?.name"
                    @click.stop
                >
                    <AndoruTextEffect
                        :text="props.state.station?.name ?? ''"
                        :effect="titleEffect"
                        :trigger="titleEffectTrigger"
                        custom-class="andoru-fx-compact"
                        :seed-color="
                            resolveStationSeedColor(props.state.station)
                        "
                    >
                        <template #suffix>
                            <BadgeCheck
                                v-if="isStationVerified"
                                class="size-3.5 shrink-0 text-blue-600 dark:text-blue-400"
                            />
                            <Gem
                                v-else-if="isStationPremium"
                                class="size-3.5 shrink-0 text-purple-600 dark:text-purple-400"
                            />
                        </template>
                    </AndoruTextEffect>
                </Link>
                <!-- No text effect: normal truncate behaviour -->
                <template v-else>
                    <Link
                        :href="stationUrl"
                        class="-mx-1.5 -my-2 max-w-full truncate px-1.5 py-2 text-sm font-semibold text-foreground no-underline"
                        :title="props.state.station?.name"
                        @click.stop
                    >
                        {{ props.state.station?.name }}
                    </Link>
                    <BadgeCheck
                        v-if="isStationVerified"
                        class="size-3.5 shrink-0 text-blue-600 dark:text-blue-400"
                    />
                    <Gem
                        v-else-if="isStationPremium"
                        class="size-3.5 shrink-0 text-purple-600 dark:text-purple-400"
                    />
                </template>
            </div>
            <Transition name="fade-slide" mode="out-in">
                <p
                    v-if="props.state.error"
                    key="error"
                    class="flex items-center gap-1 truncate text-xs text-destructive"
                >
                    <AlertCircle class="size-3 shrink-0" />
                    {{ props.state.error }}
                </p>
                <p
                    v-else-if="props.state.metadata?.title"
                    :key="metadataKey"
                    class="truncate text-xs font-normal text-muted-foreground/80"
                >
                    {{
                        props.state.metadata.artist
                            ? `${props.state.metadata.artist} — `
                            : ''
                    }}{{ props.state.metadata.title }}
                </p>
                <p
                    v-else-if="props.state.isLoading"
                    key="loading"
                    class="text-xs font-normal text-muted-foreground/80"
                >
                    {{ $t('player.loading') }}
                </p>
            </Transition>
        </div>
    </div>
</template>

<style scoped>
.fade-slide-enter-active,
.fade-slide-leave-active {
    transition:
        opacity 300ms ease-in-out,
        transform 300ms ease-in-out;
}
.fade-slide-enter-from {
    opacity: 0;
    transform: translateY(6px);
}
.fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
</style>
