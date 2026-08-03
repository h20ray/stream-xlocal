<script setup lang="ts">
import { Music } from '@lucide/vue';
import { computed, toRef } from 'vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useNowPlaying } from '@/composables/useNowPlaying';

const props = defineProps<{
    stationId: number;
}>();

const { data } = useNowPlaying(toRef(props, 'stationId'));

const show = computed(
    () => data.value.state === 'live' || data.value.state === 'stale',
);
const isStale = computed(() => data.value.state === 'stale');
</script>

<template>
    <div
        v-if="show"
        class="flex items-center gap-2 text-xs"
        :class="{ 'opacity-50': isStale }"
    >
        <Music class="size-3 shrink-0" />
        <span class="truncate">
            {{ data.artist ? `${data.artist} — ` : '' }}{{ data.title }}
        </span>
    </div>
    <Skeleton v-else-if="data.state === 'loading'" class="h-3 w-24" />
</template>
