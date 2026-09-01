<script setup lang="ts">
const props = defineProps<{
    color: { hex: string; isAccent?: boolean };
    selected: boolean;
}>();
</script>

<template>
    <button
        type="button"
        class="group relative flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-all"
        :title="props.color.hex"
        :aria-label="props.color.hex"
        :class="
            selected
                ? 'border-primary bg-primary/10 shadow-xs ring-2 ring-primary/30'
                : 'border-border hover:border-foreground/40'
        "
    >
        <span
            class="size-3.5 rounded-full border border-black/20"
            :style="{ backgroundColor: props.color.hex }"
        />
        <span class="font-mono text-[11px]">{{ props.color.hex }}</span>
        <span v-if="props.color.isAccent" class="text-[9px] text-primary"
            >★</span
        >
    </button>
</template>
