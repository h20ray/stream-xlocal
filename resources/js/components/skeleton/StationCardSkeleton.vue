<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="flex flex-col gap-3 rounded-xl p-3">
        <Skeleton class="aspect-square w-full rounded-lg" />
        <div class="flex flex-col gap-1.5">
            <Skeleton class="h-4 w-3/4 rounded" />
            <Skeleton class="h-3 w-1/2 rounded" />
        </div>
    </div>
</template>
