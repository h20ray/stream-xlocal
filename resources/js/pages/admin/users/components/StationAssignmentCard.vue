<script setup lang="ts">
import { Radio, Search, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export interface StationOption {
    id: number;
    name: string;
    logo_url: string | null;
}

const props = withDefaults(
    defineProps<{
        stations: StationOption[];
        modelValue: number[];
        ownedStationIds?: number[];
        error?: string;
    }>(),
    {
        ownedStationIds: () => [],
        error: undefined,
    },
);

const emit = defineEmits<{
    'update:modelValue': [ids: number[]];
}>();

const { t } = useI18n();
const searchQuery = ref('');

const ownedSet = computed(() => new Set(props.ownedStationIds));
const selectedSet = computed(() => new Set(props.modelValue));

const selectedStations = computed(() =>
    props.stations.filter(
        (s) => selectedSet.value.has(s.id) || ownedSet.value.has(s.id),
    ),
);

const filteredStations = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    if (!q) {
        return props.stations;
    }

    return props.stations.filter((s) => s.name.toLowerCase().includes(q));
});

function isSelected(stationId: number): boolean {
    return selectedSet.value.has(stationId) || ownedSet.value.has(stationId);
}

function toggleStation(stationId: number, checked: boolean): void {
    if (ownedSet.value.has(stationId)) {
        return;
    }

    const next = new Set(props.modelValue);

    if (checked) {
        next.add(stationId);
    } else {
        next.delete(stationId);
    }

    emit('update:modelValue', Array.from(next));
}
</script>

<template>
    <Card class="border-border bg-card shadow-sm">
        <CardHeader class="border-b">
            <CardTitle class="text-lg font-semibold">
                {{ t('users.assigned_stations') }}
            </CardTitle>
            <CardDescription>
                {{ t('users.assigned_stations_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="space-y-4 pt-6">
            <div
                v-if="selectedStations.length > 0"
                class="flex flex-wrap gap-2"
            >
                <Badge
                    v-for="station in selectedStations"
                    :key="station.id"
                    variant="secondary"
                    class="flex items-center gap-1.5 py-1 pr-1.5 pl-2.5"
                >
                    <span>{{ station.name }}</span>
                    <span
                        v-if="ownedSet.has(station.id)"
                        class="rounded bg-primary/15 px-1.5 py-0.5 text-[10px] font-medium text-primary"
                    >
                        {{ t('users.station_owner_badge') }}
                    </span>
                    <button
                        v-else
                        type="button"
                        class="rounded-full p-0.5 hover:bg-muted-foreground/20"
                        :aria-label="
                            t('users.remove_station', { station: station.name })
                        "
                        @click="toggleStation(station.id, false)"
                    >
                        <X class="size-3" />
                    </button>
                </Badge>
            </div>

            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    type="search"
                    :placeholder="t('users.search_stations_placeholder')"
                    class="pl-9"
                />
            </div>

            <div
                v-if="filteredStations.length > 0"
                class="max-h-64 space-y-2 overflow-y-auto rounded-md border p-3"
            >
                <div
                    v-for="station in filteredStations"
                    :key="station.id"
                    class="flex items-center space-x-3 rounded-md px-2 py-1.5 hover:bg-muted/50"
                >
                    <Checkbox
                        :id="`station-assign-${station.id}`"
                        :key="`station-assign-${station.id}-${isSelected(station.id) ? 'on' : 'off'}`"
                        :checked="isSelected(station.id)"
                        :disabled="ownedSet.has(station.id)"
                        @update:checked="toggleStation(station.id, !!$event)"
                    />
                    <Label
                        :for="`station-assign-${station.id}`"
                        class="flex flex-1 cursor-pointer items-center gap-2.5 text-sm font-medium"
                    >
                        <img
                            v-if="station.logo_url"
                            :src="station.logo_url"
                            alt=""
                            class="size-6 shrink-0 rounded object-cover"
                        />
                        <Radio
                            v-else
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span class="truncate">{{ station.name }}</span>
                        <Badge
                            v-if="ownedSet.has(station.id)"
                            variant="outline"
                            class="ml-auto text-[10px]"
                        >
                            {{ t('users.station_owner_badge') }}
                        </Badge>
                    </Label>
                </div>
            </div>
            <p
                v-else
                class="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground"
            >
                {{ t('users.no_stations_found') }}
            </p>

            <span v-if="error" class="text-xs font-medium text-destructive">
                {{ error }}
            </span>
        </CardContent>
    </Card>
</template>
