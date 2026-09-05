<script setup lang="ts">
import { Link as InertiaLink } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    links?: PaginationLink[];
    /** Pre-translated summary shown on the left (e.g. total records). */
    label?: string;
};

withDefaults(defineProps<Props>(), {
    links: () => [],
    label: '',
});
</script>

<template>
    <!-- Spacing (border/padding) is owned by the consumer via class passthrough. -->
    <div
        v-if="links && links.length > 3"
        class="flex flex-col items-center justify-between gap-4 text-xs sm:flex-row sm:gap-0"
    >
        <p v-if="label" class="text-muted-foreground">{{ label }}</p>
        <div v-else aria-hidden="true" />
        <div class="flex items-center gap-1">
            <template v-for="(link, idx) in links" :key="idx">
                <Button
                    v-if="link.url"
                    as-child
                    size="sm"
                    :variant="link.active ? 'default' : 'outline'"
                    class="h-8 min-w-8 px-2.5 text-xs"
                >
                    <InertiaLink :href="link.url">
                        <span v-html="link.label" />
                    </InertiaLink>
                </Button>
                <span
                    v-else
                    class="flex h-8 min-w-8 items-center justify-center px-2.5 text-xs text-muted-foreground opacity-50"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
