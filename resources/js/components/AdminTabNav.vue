<script setup lang="ts">
import type { Component } from 'vue';

type AdminTabItem = {
    id: string;
    label: string;
    icon?: Component;
};

type Props = {
    tabs: AdminTabItem[];
    active: string;
};

defineProps<Props>();

const emit = defineEmits<{
    (e: 'change', id: string): void;
}>();

function onSelect(id: string, event: Event) {
    emit('change', id);

    if (event.currentTarget) {
        (event.currentTarget as HTMLElement).scrollIntoView({
            behavior: 'smooth',
            block: 'nearest',
            inline: 'center',
        });
    }
}
</script>

<template>
    <!-- Underline tab bar for admin pages. The consumer owns the outer
         container (sticky wrapper, border, padding) via its own markup. -->
    <div class="no-scrollbar flex overflow-x-auto" role="tablist">
        <button
            v-for="tab in tabs"
            :key="tab.id"
            type="button"
            role="tab"
            class="shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium transition-colors"
            :class="[
                active === tab.id
                    ? 'border-primary font-semibold text-primary'
                    : 'border-transparent text-muted-foreground hover:text-foreground',
            ]"
            :aria-selected="active === tab.id"
            @click="onSelect(tab.id, $event)"
        >
            <span class="flex items-center gap-1.5">
                <component :is="tab.icon" v-if="tab.icon" class="size-3.5" />
                {{ tab.label }}
            </span>
        </button>
    </div>
</template>
