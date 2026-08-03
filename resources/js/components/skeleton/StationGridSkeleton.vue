<script setup lang="ts">
import StationCardSkeleton from '@/components/skeleton/StationCardSkeleton.vue';

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 10,
    },
);
</script>

<template>
    <div
        class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
    >
        <StationCardSkeleton v-for="i in count" :key="i" />
    </div>
</template>
