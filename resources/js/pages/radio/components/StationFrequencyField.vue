<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type FrequencyType = 'FM' | 'AM' | 'Streaming Online';

const props = defineProps<{
    form: {
        frequency?: string | null;
        errors?: Record<string, string>;
    };
}>();

function sanitizeFrequencyValue(input: string): string {
    const withDots = input.replace(/,/g, '.').replace(/[^0-9.]/g, '');
    const parts = withDots.split('.');

    if (parts.length > 2) {
        return `${parts[0]}.${parts.slice(1).join('')}`;
    }

    return withDots;
}

function parseFrequency(raw?: string | null): {
    type: FrequencyType;
    value: string;
} {
    if (!raw || !raw.trim()) {
        return { type: 'Streaming Online', value: '' };
    }

    const trimmed = raw.trim();
    const upper = trimmed.toUpperCase();

    if (
        upper.includes('AM') ||
        upper.includes('KHZ') ||
        upper.includes('MW') ||
        upper.includes('SW')
    ) {
        const num = sanitizeFrequencyValue(trimmed);

        if (num) {
            return { type: 'AM', value: num };
        }

        return { type: 'Streaming Online', value: '' };
    }

    if (upper.includes('FM') || upper.includes('MHZ')) {
        const num = sanitizeFrequencyValue(trimmed);

        if (num) {
            return { type: 'FM', value: num };
        }

        return { type: 'Streaming Online', value: '' };
    }

    if (/^[\d.,]+$/.test(trimmed)) {
        const num = sanitizeFrequencyValue(trimmed);

        if (num) {
            return { type: 'FM', value: num };
        }
    }

    return { type: 'Streaming Online', value: '' };
}

const initialParsed = parseFrequency(props.form.frequency);
const frequencyType = ref<FrequencyType>(initialParsed.type);
const frequencyValue = ref<string>(initialParsed.value);

function syncToForm() {
    if (frequencyType.value === 'Streaming Online') {
        props.form.frequency = 'Streaming Online';
    } else if (frequencyValue.value.trim()) {
        props.form.frequency = `${frequencyValue.value.trim()} ${frequencyType.value}`;
    } else {
        props.form.frequency = '';
    }
}

function handleTypeChange(val: any) {
    if (val !== 'FM' && val !== 'AM' && val !== 'Streaming Online') {
        return;
    }

    frequencyType.value = val;

    if (val === 'Streaming Online') {
        frequencyValue.value = '';
    }

    syncToForm();
}

function handleKeydown(e: KeyboardEvent) {
    if (
        e.key === 'Backspace' ||
        e.key === 'Delete' ||
        e.key === 'Tab' ||
        e.key === 'ArrowLeft' ||
        e.key === 'ArrowRight' ||
        e.key === 'ArrowUp' ||
        e.key === 'ArrowDown' ||
        e.key === 'Home' ||
        e.key === 'End' ||
        e.key === 'Enter' ||
        e.ctrlKey ||
        e.metaKey
    ) {
        return;
    }

    if (!/^[0-9.,]$/.test(e.key)) {
        e.preventDefault();
    }
}

const frequencyDisplayValue = computed({
    get: () => frequencyValue.value,
    set: (val: string | number) => {
        const clean = sanitizeFrequencyValue(String(val ?? ''));
        frequencyValue.value = clean;
        syncToForm();
    },
});

function handleInput(e: Event) {
    const target = e.target as HTMLInputElement;
    const originalPos = target.selectionStart;
    const clean = sanitizeFrequencyValue(target.value);

    if (clean !== target.value) {
        target.value = clean;

        if (originalPos !== null) {
            target.setSelectionRange(originalPos, originalPos);
        }
    }

    frequencyValue.value = clean;
    syncToForm();
}

function handlePaste(e: ClipboardEvent) {
    e.preventDefault();
    const pasted = e.clipboardData?.getData('text') ?? '';
    const cleanPasted = sanitizeFrequencyValue(pasted);
    const target = e.target as HTMLInputElement;
    const start = target.selectionStart ?? target.value.length;
    const end = target.selectionEnd ?? target.value.length;
    const before = target.value.slice(0, start);
    const after = target.value.slice(end);
    const result = sanitizeFrequencyValue(before + cleanPasted + after);
    target.value = result;
    frequencyValue.value = result;
    const newPos = start + cleanPasted.length;
    target.setSelectionRange(newPos, newPos);
    syncToForm();
}

watch(
    () => props.form.frequency,
    (newVal) => {
        const expected =
            frequencyType.value === 'Streaming Online'
                ? 'Streaming Online'
                : frequencyValue.value.trim()
                  ? `${frequencyValue.value.trim()} ${frequencyType.value}`
                  : '';

        if ((newVal || '') !== expected) {
            const parsed = parseFrequency(newVal);
            frequencyType.value = parsed.type;
            frequencyValue.value = parsed.value;
        }
    },
);

const placeholder = computed(() => {
    return frequencyType.value === 'AM' ? '1530' : '102.4';
});
</script>

<template>
    <div class="space-y-2">
        <Label for="frequency-type">{{ $t('radio.stations.frequency') }}</Label>
        <div class="flex gap-2">
            <div
                :class="
                    frequencyType === 'Streaming Online'
                        ? 'w-full'
                        : 'w-1/2 sm:w-2/5'
                "
            >
                <Select
                    :model-value="frequencyType"
                    @update:model-value="handleTypeChange"
                >
                    <SelectTrigger id="frequency-type" class="w-full">
                        <SelectValue
                            :placeholder="$t('radio.stations.frequency_type')"
                        />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="FM">FM</SelectItem>
                        <SelectItem value="AM">AM</SelectItem>
                        <SelectItem value="Streaming Online">
                            {{ $t('radio.stations.frequency_type_online') }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div
                v-if="frequencyType !== 'Streaming Online'"
                class="w-1/2 sm:w-3/5"
            >
                <Input
                    id="frequency-value"
                    v-model="frequencyDisplayValue"
                    type="text"
                    inputmode="decimal"
                    :placeholder="placeholder"
                    @keydown="handleKeydown"
                    @input="handleInput"
                    @paste="handlePaste"
                />
            </div>
        </div>
        <InputError :message="props.form.errors?.frequency" />
    </div>
</template>
