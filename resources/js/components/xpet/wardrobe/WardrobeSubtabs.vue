<script setup lang="ts">
import { Crown, Palette, Sparkles, User } from '@lucide/vue';

export type WardrobeTab = 'skins' | 'hats' | 'emotes' | 'profile';

defineProps<{
    modelValue: WardrobeTab;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: WardrobeTab): void;
}>();

const TABS: WardrobeTab[] = ['skins', 'hats', 'emotes', 'profile'];
</script>

<template>
    <div
        role="tablist"
        class="flex flex-wrap items-center gap-1 rounded-2xl border border-border bg-muted/40 p-1"
    >
        <button
            v-for="tab in TABS"
            :key="tab"
            type="button"
            role="tab"
            :aria-selected="modelValue === tab"
            class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold transition-all"
            :class="
                modelValue === tab
                    ? 'bg-background text-foreground shadow-xs'
                    : 'text-muted-foreground hover:text-foreground'
            "
            @click="emit('update:modelValue', tab)"
        >
            <Palette v-if="tab === 'skins'" class="size-3.5" />
            <Crown v-else-if="tab === 'hats'" class="size-3.5" />
            <Sparkles v-else-if="tab === 'emotes'" class="size-3.5" />
            <User v-else class="size-3.5" />
            <span>{{ $t(`xpet.wardrobe.${tab}_tab`) }}</span>
        </button>
    </div>
</template>
