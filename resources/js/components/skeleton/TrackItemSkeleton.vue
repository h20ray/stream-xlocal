<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';

withDefaults(
    defineProps<{
        count?: number;
    }>(),
    {
        count: 5,
    },
);
</script>

<template>
    <div class="space-y-2">
        <div
            v-for="i in count"
            :key="i"
            class="flex items-center justify-between rounded-lg border p-3"
        >
            <div class="flex items-center gap-3">
                <Skeleton class="size-10 rounded" />
                <div class="space-y-1.5">
                    <Skeleton class="h-4 w-32 rounded" />
                    <Skeleton class="h-3 w-24 rounded" />
                </div>
            </div>
            <Skeleton class="h-8 w-20 rounded" />
        </div>
    </div>
</template>
