<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertCircle, BadgeCheck, Gem, Music } from '@lucide/vue';
import { computed } from 'vue';
import type { PlayerState } from '@/composables/useXLocalPlayer';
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
}>();

const stationUrl = computed(() =>
    props.state.station ? getPublicStationUrl(props.state.station) : '#',
);

const metadataKey = computed(
    () =>
        `title:${props.state.metadata.title ?? ''}:${
            props.state.metadata.artist ?? ''
        }`,
);
</script>

<template>
    <div
        class="flex min-w-0 flex-1 items-center gap-3 select-none"
        :class="{
            'cursor-pointer transition-opacity hover:opacity-85':
                props.state.station?.lyricsEnabled ||
                props.state.station?.supportsRequests,
        }"
        @click="emit('clickBar')"
    >
        <div
            class="relative size-9 shrink-0 overflow-hidden rounded-md bg-muted"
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
            />
            <!-- Placeholder icon -->
            <div
                v-if="
                    !props.barTransition.layerA.value &&
                    !props.barTransition.layerB.value
                "
                class="flex size-full items-center justify-center"
            >
                <Music class="size-4 text-muted-foreground" />
            </div>
        </div>

        <!-- Track info / error -->
        <div class="min-w-0">
            <div class="flex min-w-0 items-center gap-1">
                <Link
                    :href="stationUrl"
                    class="max-w-full truncate text-sm font-medium text-foreground no-underline"
                    :title="props.state.station?.name"
                    @click.stop
                >
                    {{ props.state.station?.name }}
                </Link>
                <BadgeCheck
                    v-if="props.state.station?.isVerified"
                    class="size-3.5 shrink-0 text-blue-400"
                />
                <Gem
                    v-else-if="props.state.station?.isPremium"
                    class="size-3.5 shrink-0 text-purple-400"
                />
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
                    class="truncate text-xs text-muted-foreground"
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
                    class="text-xs text-muted-foreground"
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
