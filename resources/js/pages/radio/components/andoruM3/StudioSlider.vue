<script setup lang="ts">
import { Label } from '@/components/ui/label';

const props = defineProps<{
    label: string;
    min: number;
    max: number;
    step: number;
    modelValue: number;
    valueText: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
}>();

const inputId = `studio-slider-${Math.random().toString(36).slice(2, 9)}`;
</script>

<template>
    <div class="space-y-1">
        <div class="flex justify-between text-xs">
            <Label :for="inputId" class="text-muted-foreground">{{
                props.label
            }}</Label>
            <span class="font-mono text-[11px]">{{ props.valueText }}</span>
        </div>
        <input
            :id="inputId"
            type="range"
            :min="props.min"
            :max="props.max"
            :step="props.step"
            :value="props.modelValue"
            class="h-2 w-full cursor-pointer rounded-lg bg-muted accent-primary"
            :aria-label="props.label"
            @input="
                emit(
                    'update:modelValue',
                    Number(($event.target as HTMLInputElement).value),
                )
            "
        />
    </div>
</template>
