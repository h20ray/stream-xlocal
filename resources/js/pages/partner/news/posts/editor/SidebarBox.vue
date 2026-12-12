<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';
import { Card, CardContent } from '@/components/ui/card';

/**
 * WordPress "postbox": a titled sidebar box that can be folded away.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        defaultOpen?: boolean;
    }>(),
    { defaultOpen: true },
);

const isOpen = ref(props.defaultOpen);
</script>

<template>
    <Card class="gap-0 overflow-hidden py-0">
        <h3>
            <button
                type="button"
                class="flex min-h-12 w-full items-center justify-between gap-2 px-4 text-left text-base font-semibold transition-colors outline-none hover:bg-muted/50 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                :class="isOpen ? 'border-b' : ''"
                :aria-expanded="isOpen"
                @click="isOpen = !isOpen"
            >
                {{ title }}
                <ChevronDown
                    class="size-5 shrink-0 text-muted-foreground transition-transform"
                    :class="isOpen ? 'rotate-180' : ''"
                />
            </button>
        </h3>
        <CardContent v-show="isOpen" class="space-y-3 p-4 text-base">
            <slot />
        </CardContent>
    </Card>
</template>
