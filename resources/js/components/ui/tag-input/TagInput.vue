<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue?: string;
        placeholder?: string;
        disabled?: boolean;
    }>(),
    {
        modelValue: '',
        placeholder: 'Add tags...',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const inputValue = ref('');

const tagList = computed<string[]>(() => {
    if (!props.modelValue) {
        return [];
    }

    return props.modelValue
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean);
});

function emitTags(tags: string[]) {
    const unique = Array.from(new Set(tags));
    emit('update:modelValue', unique.join(', '));
}

function addTag(raw: string) {
    const cleaned = raw.trim().replace(/^,+|,+$/g, '');
    if (!cleaned) {
        return;
    }

    const newTags = cleaned
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean);

    if (newTags.length > 0) {
        emitTags([...tagList.value, ...newTags]);
        inputValue.value = '';
    }
}

function removeTag(index: number) {
    if (props.disabled) {
        return;
    }

    const updated = [...tagList.value];
    updated.splice(index, 1);
    emitTags(updated);
}

function handleKeyDown(event: KeyboardEvent) {
    if (props.disabled) {
        return;
    }

    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        addTag(inputValue.value);
    } else if (event.key === 'Backspace' && !inputValue.value && tagList.value.length > 0) {
        removeTag(tagList.value.length - 1);
    }
}

function handleInput() {
    if (inputValue.value.includes(',')) {
        addTag(inputValue.value);
    }
}

function handleBlur() {
    if (inputValue.value.trim()) {
        addTag(inputValue.value);
    }
}

function handlePaste(event: ClipboardEvent) {
    const pasted = event.clipboardData?.getData('text');
    if (pasted) {
        event.preventDefault();
        addTag(pasted);
    }
}

function focusInput() {
    inputRef.value?.focus();
}
</script>

<template>
    <div
        class="flex min-h-[40px] w-full flex-wrap items-center gap-1.5 rounded-md border border-input bg-transparent px-3 py-1.5 text-sm ring-offset-background transition-colors focus-within:border-ring focus-within:ring-2 focus-within:ring-ring/50 focus-within:ring-offset-0 disabled:cursor-not-allowed disabled:opacity-50"
        :class="{ 'opacity-50 pointer-events-none': disabled }"
        @click="focusInput"
    >
        <!-- Tag Pills -->
        <span
            v-for="(tag, index) in tagList"
            :key="`${tag}-${index}`"
            class="inline-flex items-center gap-1.5 rounded-md border border-border/60 bg-muted/80 px-2 py-0.5 text-xs font-medium text-foreground transition-colors hover:bg-muted"
        >
            <span>{{ tag }}</span>
            <button
                type="button"
                class="rounded-xs p-0.5 text-muted-foreground hover:bg-background/80 hover:text-foreground"
                :disabled="disabled"
                @click.stop="removeTag(index)"
            >
                <X class="size-3" />
                <span class="sr-only">Remove {{ tag }}</span>
            </button>
        </span>

        <!-- Active Typing Input -->
        <input
            ref="inputRef"
            v-model="inputValue"
            type="text"
            class="flex-1 min-w-[120px] bg-transparent py-0.5 text-sm text-foreground outline-none placeholder:text-muted-foreground"
            :placeholder="tagList.length === 0 ? placeholder : ''"
            :disabled="disabled"
            @keydown="handleKeyDown"
            @input="handleInput"
            @blur="handleBlur"
            @paste="handlePaste"
        />
    </div>
</template>
