<script setup lang="ts">
import { GitMerge, RefreshCw, Search, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import TrackMergeDialog from './TrackMergeDialog.vue';

interface Item {
    title: string;
    artist: string;
    content_type: string;
    play_count: number;
    last_played: string | null;
}

const props = defineProps<{
    isOpen: boolean;
    contentType: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'updated'): void;
}>();

const { t } = useI18n();

const items = ref<Item[]>([]);
const searchQuery = ref('');
const loading = ref(false);
const recategorizingItem = ref<string | null>(null);

// Multi-select & Merge State
const selectedItems = ref<Item[]>([]);
const isMergeModalOpen = ref(false);

const contentTypeTitles: Record<string, string> = {
    song: t('radio.analytics.type_song'),
    ad_spot: t('radio.analytics.type_ad_spot'),
    sweeper: t('radio.analytics.type_sweeper'),
    station_id: t('radio.analytics.type_station_id'),
    promo: t('radio.analytics.type_promo'),
    cue_code: t('radio.analytics.type_cue_code'),
};

watch(
    () => [props.isOpen, props.contentType],
    ([open]) => {
        if (open) {
            searchQuery.value = '';
            selectedItems.value = [];
            fetchItems();
        }
    },
);

async function fetchItems(): Promise<void> {
    if (!props.contentType) {
        return;
    }

    loading.value = true;

    try {
        const url = `/admin/radio/analytics/classification-items?type=${props.contentType}&search=${encodeURIComponent(searchQuery.value)}`;
        const res = await fetch(url);

        if (res.ok) {
            const data = await res.json();
            items.value = data.data || [];
        }
    } catch (err) {
        console.error('Fetch Classification Items Error:', err);
    } finally {
        loading.value = false;
    }
}

function handleSearch(): void {
    fetchItems();
}

async function recategorizeItem(item: Item, newType: string): Promise<void> {
    if (newType === item.content_type) {
        return;
    }

    recategorizingItem.value = `${item.artist}-${item.title}`;

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const res = await fetch('/admin/radio/analytics/recategorize', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                title: item.title,
                artist: item.artist,
                new_type: newType,
            }),
        });

        if (res.ok) {
            fetchItems();
            emit('updated');
        }
    } catch (err) {
        console.error('Re-categorize Error:', err);
    } finally {
        recategorizingItem.value = null;
    }
}

function toggleSelectItem(item: Item): void {
    const idx = selectedItems.value.findIndex(
        (i) => i.title === item.title && i.artist === item.artist,
    );

    if (idx >= 0) {
        selectedItems.value.splice(idx, 1);
    } else {
        selectedItems.value.push(item);
    }
}

function isSelected(item: Item): boolean {
    return selectedItems.value.some(
        (i) => i.title === item.title && i.artist === item.artist,
    );
}

function handleMerged(): void {
    selectedItems.value = [];
    fetchItems();
    emit('updated');
}

const formattedTypeTitle = computed(() => {
    return contentTypeTitles[props.contentType] || props.contentType;
});
</script>

<template>
    <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
    >
        <Card class="w-full max-w-3xl border-border bg-card shadow-xl">
            <CardHeader class="pb-3">
                <div class="flex items-center justify-between">
                    <div class="space-y-1">
                        <CardTitle
                            class="flex items-center gap-2.5 text-lg font-bold"
                        >
                            {{ formattedTypeTitle }}
                            <Badge variant="outline" class="text-xs capitalize">
                                {{ contentType }}
                            </Badge>
                        </CardTitle>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t('radio.analytics.classification_modal.desc')
                            }}
                        </p>
                    </div>

                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8"
                        @click="emit('close')"
                    >
                        <X class="size-4" />
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="space-y-4">
                <!-- Search & Action Bar -->
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="relative w-full sm:w-72">
                        <Search
                            class="absolute top-2.5 left-2.5 size-3.5 text-muted-foreground"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            :placeholder="
                                $t(
                                    'radio.analytics.classification_modal.search_placeholder',
                                )
                            "
                            class="w-full rounded-md border border-input bg-background py-1.5 pr-3 pl-8 text-xs focus:ring-1 focus:ring-primary focus:outline-none"
                            @keyup.enter="handleSearch"
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            v-if="selectedItems.length >= 2"
                            size="sm"
                            class="h-8 gap-1.5 text-xs"
                            @click="isMergeModalOpen = true"
                        >
                            <GitMerge class="size-3.5" />
                            {{
                                $t(
                                    'radio.analytics.classification_modal.merge_selected',
                                    {
                                        count: selectedItems.length,
                                    },
                                )
                            }}
                        </Button>

                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            :disabled="loading"
                            @click="fetchItems"
                        >
                            <RefreshCw
                                class="size-3.5"
                                :class="loading ? 'animate-spin' : ''"
                            />
                        </Button>
                    </div>
                </div>

                <!-- Items Data Table -->
                <div
                    class="max-h-96 overflow-y-auto rounded-lg border border-border/60"
                >
                    <table class="w-full text-left text-xs">
                        <thead
                            class="sticky top-0 z-10 border-b border-border bg-muted/80 text-muted-foreground backdrop-blur-xs"
                        >
                            <tr>
                                <th class="w-8 px-3 py-2 text-center">#</th>
                                <th class="px-3 py-2 font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_title',
                                        )
                                    }}
                                </th>
                                <th class="px-3 py-2 font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_artist',
                                        )
                                    }}
                                </th>
                                <th class="px-3 py-2 text-center font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_plays',
                                        )
                                    }}
                                </th>
                                <th class="px-3 py-2 font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_last_played',
                                        )
                                    }}
                                </th>
                                <th class="px-3 py-2 text-right font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_actions',
                                        )
                                    }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr
                                v-for="(item, idx) in items"
                                :key="idx"
                                class="hover:bg-muted/20"
                                :class="isSelected(item) ? 'bg-primary/5' : ''"
                            >
                                <td class="px-3 py-2 text-center">
                                    <input
                                        type="checkbox"
                                        :checked="isSelected(item)"
                                        class="size-3.5 rounded border-input text-primary focus:ring-primary"
                                        @change="toggleSelectItem(item)"
                                    />
                                </td>
                                <td
                                    class="px-3 py-2 font-medium text-foreground"
                                >
                                    {{ item.title }}
                                </td>
                                <td class="px-3 py-2 text-muted-foreground">
                                    {{ item.artist }}
                                </td>
                                <td
                                    class="px-3 py-2 text-center font-mono font-semibold"
                                >
                                    {{ item.play_count }}
                                </td>
                                <td class="px-3 py-2 text-muted-foreground">
                                    {{
                                        item.last_played
                                            ? new Date(
                                                  item.last_played,
                                              ).toLocaleString()
                                            : '—'
                                    }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <select
                                        :value="item.content_type"
                                        :disabled="
                                            recategorizingItem ===
                                            `${item.artist}-${item.title}`
                                        "
                                        class="rounded border border-input bg-background px-2 py-1 text-[11px] focus:ring-1 focus:ring-primary focus:outline-none"
                                        @change="
                                            (e) =>
                                                recategorizeItem(
                                                    item,
                                                    (
                                                        e.target as HTMLSelectElement
                                                    ).value,
                                                )
                                        "
                                    >
                                        <option value="song">
                                            {{
                                                $t('radio.analytics.type_song')
                                            }}
                                        </option>
                                        <option value="ad_spot">
                                            {{
                                                $t(
                                                    'radio.analytics.type_ad_spot',
                                                )
                                            }}
                                        </option>
                                        <option value="sweeper">
                                            {{
                                                $t(
                                                    'radio.analytics.type_sweeper',
                                                )
                                            }}
                                        </option>
                                        <option value="station_id">
                                            {{
                                                $t(
                                                    'radio.analytics.type_station_id',
                                                )
                                            }}
                                        </option>
                                        <option value="promo">
                                            {{
                                                $t('radio.analytics.type_promo')
                                            }}
                                        </option>
                                        <option value="cue_code">
                                            {{
                                                $t(
                                                    'radio.analytics.type_cue_code',
                                                )
                                            }}
                                        </option>
                                    </select>
                                </td>
                            </tr>
                            <tr v-if="items.length === 0 && !loading">
                                <td
                                    colspan="6"
                                    class="py-8 text-center text-xs text-muted-foreground"
                                >
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.no_items',
                                        )
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-muted-foreground">
                        {{
                            $t(
                                'radio.analytics.classification_modal.item_count',
                                {
                                    count: items.length,
                                },
                            )
                        }}
                    </span>

                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-7 text-xs"
                        @click="emit('close')"
                    >
                        {{ $t('radio.analytics.classification_modal.close') }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Track Merge Dialog -->
        <TrackMergeDialog
            :is-open="isMergeModalOpen"
            :selected-items="
                selectedItems.map((i) => ({
                    title: i.title,
                    artist: i.artist,
                    play_count: i.play_count,
                }))
            "
            @close="isMergeModalOpen = false"
            @merged="handleMerged"
        />
    </div>
</template>
