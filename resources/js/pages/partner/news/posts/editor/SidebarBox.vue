<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';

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
    <section
        class="overflow-hidden rounded-md border border-white/15 bg-gray-900"
    >
        <h3>
            <button
                type="button"
                class="flex min-h-12 w-full items-center justify-between gap-2 border-b border-white/10 px-4 text-left text-base font-semibold text-white hover:bg-white/5"
                :aria-expanded="isOpen"
                @click="isOpen = !isOpen"
            >
                {{ title }}
                <ChevronDown
                    class="size-5 shrink-0 text-white/60 transition-transform"
                    :class="isOpen ? 'rotate-180' : ''"
                />
            </button>
        </h3>
        <div v-show="isOpen" class="space-y-3 p-4 text-base text-white/90">
            <slot />
        </div>
    </section>
</template>
