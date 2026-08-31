<script setup lang="ts">
import StationCardSkeleton from '@/components/skeleton/StationCardSkeleton.vue';

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 24,
    },
);
</script>

<template>
    <div
        class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8"
    >
        <StationCardSkeleton v-for="i in count" :key="i" />
    </div>
</template>
