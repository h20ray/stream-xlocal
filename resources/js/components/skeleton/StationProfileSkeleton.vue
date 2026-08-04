<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="w-full">
        <!-- Hero Cover Banner Skeleton -->
        <div class="relative -mx-6 -mt-6 mb-4">
            <Skeleton
                class="w-full rounded-none"
                style="aspect-ratio: 16/9; max-height: 480px"
            />

            <!-- Desktop Profile Info Overlay -->
            <div
                class="absolute inset-x-0 bottom-0 mx-auto hidden max-w-5xl px-4 pb-5 sm:block sm:px-6"
            >
                <div class="flex items-end gap-4">
                    <Skeleton
                        class="size-28 shrink-0 rounded-2xl ring-4 ring-background"
                    />
                    <div class="flex-1 space-y-2 pb-1">
                        <Skeleton class="h-4 w-24 rounded-full" />
                        <Skeleton class="h-8 w-64 rounded-md" />
                        <Skeleton class="h-4 w-40 rounded" />
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <Skeleton class="h-11 w-40 rounded-md" />
                    <Skeleton class="h-11 w-28 rounded-md" />
                    <Skeleton class="h-11 w-28 rounded-md" />
                </div>
            </div>
        </div>

        <!-- Mobile Profile Info Skeleton -->
        <div class="block px-4 sm:hidden">
            <div class="relative z-10 mx-auto -mt-20 size-24 shrink-0">
                <Skeleton
                    class="size-full rounded-2xl ring-4 ring-background"
                />
            </div>
            <div class="mt-3 flex flex-col items-center gap-2 text-center">
                <Skeleton class="h-4 w-20 rounded-full" />
                <Skeleton class="h-7 w-48 rounded-md" />
                <Skeleton class="h-4 w-32 rounded" />
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                <Skeleton class="h-11 flex-1 rounded-md" />
                <Skeleton class="h-11 flex-1 rounded-md" />
            </div>
        </div>

        <!-- Content Grid Skeleton -->
        <div class="-mx-6 mt-6">
            <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6">
                <div class="grid gap-10 lg:grid-cols-3">
                    <!-- Left Column -->
                    <div class="space-y-6 lg:col-span-2">
                        <div class="space-y-3 rounded-xl border bg-card p-6">
                            <Skeleton class="h-4 w-full" />
                            <Skeleton class="h-4 w-5/6" />
                            <Skeleton class="h-4 w-4/6" />
                        </div>
                    </div>
                    <!-- Right Sidebar -->
                    <div class="space-y-6">
                        <div class="space-y-3 rounded-xl border bg-card p-6">
                            <Skeleton class="h-5 w-32" />
                            <Skeleton class="h-10 w-full rounded-md" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
