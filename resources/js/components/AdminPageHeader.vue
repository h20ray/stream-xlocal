<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
};

withDefaults(defineProps<Props>(), {
    description: undefined,
});
</script>

<template>
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ title }}
                </h1>
                <slot name="title-extra" />
            </div>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <div
            v-if="$slots.actions"
            class="flex shrink-0 flex-wrap items-center gap-2"
        >
            <slot name="actions" />
        </div>
    </div>
</template>
