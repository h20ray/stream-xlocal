<script setup lang="ts">
import { Loader2, Search, X } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

interface StationOption {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
}

const props = defineProps<{
    modelValue: number[];
    stations: StationOption[];
    disabled?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: number[]): void;
}>();

const { t } = useI18n();

const open = ref(false);
const search = ref('');
const loading = ref(false);
const suggestions = ref<StationOption[]>([]);
const selectedStations = ref<StationOption[]>([]);

// Seed pill list from the server-side resolved stations (Inertia page prop).
watch(
    () => props.stations,
    (stations) => {
        selectedStations.value = stations.filter((s) =>
            props.modelValue.includes(s.id),
        );
    },
    { immediate: true },
);

// Incrementing request id so out-of-order search responses are discarded
let fetchRequestId = 0;

const debouncedFetch = useDebounceFn(fetchSuggestions, 250);

watch(search, () => {
    open.value = true;
    debouncedFetch();
});

// Populate the suggestion list when the popover opens with an empty query so
// users see published stations instead of a misleading empty state.
watch(open, (isOpen) => {
    if (isOpen && search.value === '') {
        debouncedFetch();
    }
});

async function fetchSuggestions(): Promise<void> {
    const query = search.value.trim();
    const params = new URLSearchParams();

    if (query) {
        params.set('search', query);
    }

    props.modelValue.forEach((id) => params.append('exclude[]', String(id)));

    const requestId = ++fetchRequestId;
    loading.value = true;

    try {
        const res = await fetch(
            `/admin/radio/plugins/auto-harvester/stations?${params.toString()}`,
            { headers: { Accept: 'application/json' } },
        );

        // Discard stale responses from superseded search changes
        if (requestId !== fetchRequestId) {
            return;
        }

        if (!res.ok) {
            suggestions.value = [];

            return;
        }

        const data = (await res.json()) as { stations: StationOption[] };
        suggestions.value = data.stations ?? [];
    } catch {
        if (requestId === fetchRequestId) {
            suggestions.value = [];
        }
    } finally {
        if (requestId === fetchRequestId) {
            loading.value = false;
        }
    }
}

function selectStation(station: StationOption): void {
    if (props.modelValue.includes(station.id)) {
        return;
    }

    selectedStations.value.push(station);
    emit('update:modelValue', [...props.modelValue, station.id]);
    search.value = '';
}

function removeStation(id: number): void {
    selectedStations.value = selectedStations.value.filter((s) => s.id !== id);
    emit(
        'update:modelValue',
        props.modelValue.filter((stationId) => stationId !== id),
    );
}

function clearAll(): void {
    selectedStations.value = [];
    emit('update:modelValue', []);
}

const selectedCount = computed(() => props.modelValue.length);
</script>

<template>
    <Popover v-model:open="open" :disabled="disabled">
        <PopoverTrigger as-child>
            <div
                class="flex min-h-9 w-full flex-wrap items-center gap-1.5 rounded-md border border-input bg-background px-2 py-1.5 shadow-xs transition-[box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
                :class="
                    disabled ? 'cursor-not-allowed opacity-50' : 'cursor-text'
                "
            >
                <Badge
                    v-for="station in selectedStations"
                    :key="station.id"
                    variant="secondary"
                    class="h-6 gap-1 rounded-full pr-0.5 text-[11px] font-normal"
                >
                    <img
                        v-if="station.logo_url"
                        :src="station.logo_url"
                        :alt="station.name"
                        class="size-3.5 rounded-full object-cover"
                    />
                    <span class="max-w-40 truncate">{{ station.name }}</span>
                    <button
                        type="button"
                        class="rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        :aria-label="
                            t('radio.plugins.auto_probe.scope_remove', {
                                name: station.name,
                            })
                        "
                        @click.stop="removeStation(station.id)"
                    >
                        <X class="size-3" />
                    </button>
                </Badge>

                <div class="relative flex min-w-24 flex-1 items-center">
                    <Search
                        class="pointer-events-none absolute left-1.5 size-3.5 shrink-0 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="text"
                        :disabled="disabled"
                        :placeholder="
                            t('radio.plugins.auto_probe.scope_placeholder')
                        "
                        class="h-6 w-full min-w-24 bg-transparent pr-2 pl-7 text-xs placeholder:text-muted-foreground focus:outline-none disabled:cursor-not-allowed"
                        @focus="open = true"
                        @click.stop="open = true"
                        @keydown.enter.prevent="
                            suggestions[0] && selectStation(suggestions[0])
                        "
                        @keydown.escape.prevent="open = false"
                    />
                </div>

                <button
                    v-if="selectedCount > 0"
                    type="button"
                    :aria-label="t('radio.plugins.auto_probe.scope_clear_all')"
                    class="rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    @click.stop="clearAll"
                >
                    <X class="size-3.5" />
                </button>
            </div>
        </PopoverTrigger>

        <PopoverContent
            align="start"
            class="w-[var(--reka-popover-trigger-width)] p-1"
        >
            <ul class="max-h-64 overflow-y-auto">
                <li
                    v-if="loading"
                    class="flex items-center gap-2 px-2.5 py-2 text-xs text-muted-foreground"
                >
                    <Loader2 class="size-3 animate-spin" />
                    <span>{{
                        t('radio.plugins.auto_probe.scope_searching')
                    }}</span>
                </li>
                <li
                    v-else-if="suggestions.length === 0"
                    class="px-2.5 py-2 text-xs text-muted-foreground"
                >
                    <span>{{
                        t('radio.plugins.auto_probe.scope_no_results')
                    }}</span>
                </li>
                <li v-for="suggestion in suggestions" :key="suggestion.id">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-xs hover:bg-accent hover:text-accent-foreground focus:outline-none focus-visible:bg-accent focus-visible:text-accent-foreground"
                        @click="selectStation(suggestion)"
                    >
                        <img
                            v-if="suggestion.logo_url"
                            :src="suggestion.logo_url"
                            :alt="suggestion.name"
                            class="size-4 rounded-full object-cover"
                        />
                        <span class="truncate">{{ suggestion.name }}</span>
                    </button>
                </li>
            </ul>
        </PopoverContent>
    </Popover>
</template>
