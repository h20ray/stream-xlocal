<script setup lang="ts">
import {
    AlertTriangle,
    GitMerge,
    Lightbulb,
    Music,
    RefreshCw,
    Search,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import TrackMergeDialog from './TrackMergeDialog.vue';

interface Item {
    title: string;
    artist: string;
    content_type: string;
    play_count: number;
    last_played: string | null;
    catalog_match_found: boolean | null;
    suggested_type: string | null;
    matched_track_name: string | null;
}

interface Suggestion {
    title: string;
    artist: string;
    catalog_match_found: boolean;
    suggested_type: string | null;
    matched_track_name: string | null;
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

// Suggestions hydrate in place after the items table renders; the catalog
// lookup runs in a separate request so a cold iTunes cache never blocks it.
const suggestionsLoading = ref(false);

// Incrementing request id so out-of-order pagination responses are discarded
let fetchRequestId = 0;

// Pagination State
const currentPage = ref(1);
const lastPage = ref(1);
const totalItems = ref(0);

// Multi-select & Merge State
const selectedItems = ref<Item[]>([]);
const isMergeModalOpen = ref(false);

// Recommendations toggle for the re-classification suggestion panel
const showRecommendations = ref(false);
const ignoredSuggestions = ref<Set<string>>(new Set());

function ignoreSuggestion(item: Item): void {
    ignoredSuggestions.value.add(itemKey(item));
}

function isSuggestionIgnored(item: Item): boolean {
    return ignoredSuggestions.value.has(itemKey(item));
}

const recommendedItems = computed(() => {
    return items.value.filter(
        (item) =>
            item.suggested_type &&
            item.suggested_type !== item.content_type &&
            !isSuggestionIgnored(item),
    );
});

const contentTypeOptions: Array<{ value: string; label: string }> = [
    { value: 'song', label: 'type_song' },
    { value: 'ad_spot', label: 'type_ad_spot' },
    { value: 'sweeper', label: 'type_sweeper' },
    { value: 'station_id', label: 'type_station_id' },
    { value: 'promo', label: 'type_promo' },
    { value: 'cue_code', label: 'type_cue_code' },
    { value: 'news', label: 'type_news' },
];

function itemKey(item: Item): string {
    // Content type is part of the identity: the classification endpoint groups
    // by (title, artist, content_type), so the same title+artist can appear
    // once per type on a page. Keying on type keeps v-for keys and the
    // in-flight recategorize guard unique.
    return `${item.artist}|${item.title}|${item.content_type}`;
}

function contentTypeTitle(value: string): string {
    return contentTypeTitles[value] || value;
}

const contentTypeTitles: Record<string, string> = {
    song: t('radio.analytics.type_song'),
    ad_spot: t('radio.analytics.type_ad_spot'),
    sweeper: t('radio.analytics.type_sweeper'),
    station_id: t('radio.analytics.type_station_id'),
    promo: t('radio.analytics.type_promo'),
    cue_code: t('radio.analytics.type_cue_code'),
    news: t('radio.analytics.type_news'),
};

watch(
    () => [props.isOpen, props.contentType],
    ([open]) => {
        if (open) {
            searchQuery.value = '';
            selectedItems.value = [];
            showRecommendations.value = false;
            ignoredSuggestions.value.clear();
            currentPage.value = 1;
            fetchItems(1);
        }
    },
);

async function fetchItems(page = 1): Promise<void> {
    if (!props.contentType) {
        return;
    }

    loading.value = true;
    currentPage.value = page;
    const requestId = ++fetchRequestId;

    try {
        const url = `/admin/radio/analytics/classification-items?type=${props.contentType}&search=${encodeURIComponent(searchQuery.value)}&page=${page}`;
        const res = await fetch(url);

        // Discard stale responses from superseded page/search requests
        if (requestId !== fetchRequestId) {
            return;
        }

        if (res.ok) {
            const data = await res.json();
            items.value = data.data || [];
            currentPage.value = data.current_page || 1;
            lastPage.value = data.last_page || 1;
            totalItems.value = data.total || 0;

            void fetchSuggestions();
        }
    } catch (err) {
        if (requestId === fetchRequestId) {
            console.error('Fetch Classification Items Error:', err);
        }
    } finally {
        if (requestId === fetchRequestId) {
            loading.value = false;
        }
    }
}

/**
 * Fetch iTunes catalog suggestions for the current page and merge them into
 * the rendered items. Uses a shared request id so pagination/search changes
 * discard stale suggestion responses.
 */
async function fetchSuggestions(): Promise<void> {
    suggestionsLoading.value = true;
    const requestId = fetchRequestId;

    try {
        const url = `/admin/radio/analytics/classification-suggestions?type=${props.contentType}&search=${encodeURIComponent(searchQuery.value)}&page=${currentPage.value}`;
        const res = await fetch(url);

        if (requestId !== fetchRequestId || !res.ok) {
            return;
        }

        const data = await res.json();
        const suggestions = (data.suggestions || []) as Suggestion[];
        const byKey = new Map(
            suggestions.map((s) => [`${s.artist}|${s.title}`, s]),
        );

        items.value = items.value.map((item) => {
            const match = byKey.get(`${item.artist}|${item.title}`);

            if (!match) {
                return item;
            }

            return {
                ...item,
                catalog_match_found: match.catalog_match_found,
                suggested_type: match.suggested_type,
                matched_track_name: match.matched_track_name,
            };
        });
    } catch (err) {
        if (requestId === fetchRequestId) {
            console.error('Fetch Classification Suggestions Error:', err);
        }
    } finally {
        if (requestId === fetchRequestId) {
            suggestionsLoading.value = false;
        }
    }
}

function handleSearch(): void {
    fetchItems(1);
}

async function recategorizeItem(item: Item, newType: string): Promise<void> {
    if (newType === item.content_type) {
        return;
    }

    recategorizingItem.value = itemKey(item);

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
            fetchItems(currentPage.value);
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
    fetchItems(currentPage.value);
    emit('updated');
}

const formattedTypeTitle = computed(() => {
    return contentTypeTitles[props.contentType] || props.contentType;
});
</script>

<template>
    <Dialog :open="isOpen" @update:open="(open) => !open && emit('close')">
        <DialogContent class="sm:max-w-4xl">
            <DialogHeader class="pb-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="space-y-1">
                        <DialogTitle
                            class="flex items-center gap-2.5 text-lg font-bold"
                        >
                            {{ formattedTypeTitle }}
                            <Badge variant="outline" class="text-xs capitalize">
                                {{ contentType }}
                            </Badge>
                        </DialogTitle>
                        <DialogDescription class="text-xs">
                            {{
                                $t('radio.analytics.classification_modal.desc')
                            }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="space-y-4">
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

                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            v-if="selectedItems.length >= 2"
                            size="sm"
                            class="h-8 shrink-0 gap-1.5 text-xs whitespace-nowrap"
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
                            variant="outline"
                            size="sm"
                            class="h-8 shrink-0 gap-1.5 text-xs whitespace-nowrap"
                            :class="
                                showRecommendations
                                    ? 'border-primary/60 bg-primary/5 text-primary'
                                    : ''
                            "
                            @click="showRecommendations = !showRecommendations"
                        >
                            <Lightbulb class="size-3.5" />
                            {{
                                $t(
                                    'radio.analytics.classification_modal.show_recommendations',
                                )
                            }}
                            <Badge
                                v-if="recommendedItems.length > 0"
                                variant="secondary"
                                class="ml-0.5 h-4 px-1.5 text-[10px] font-semibold text-primary"
                            >
                                {{ recommendedItems.length }}
                            </Badge>
                        </Button>

                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 shrink-0"
                            :disabled="loading"
                            @click="fetchItems(currentPage)"
                        >
                            <RefreshCw
                                class="size-3.5"
                                :class="loading ? 'animate-spin' : ''"
                            />
                        </Button>
                    </div>
                </div>

                <!-- Recommendation Panel -->
                <div
                    v-if="showRecommendations"
                    class="flex flex-col gap-2 rounded-lg border border-primary/20 bg-primary/5 p-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-foreground">
                            {{
                                $t(
                                    'radio.analytics.classification_modal.recommendations_title',
                                )
                            }}
                        </span>
                        <Badge
                            variant="outline"
                            class="border-primary/30 bg-primary/10 text-[10px] text-primary"
                        >
                            {{ recommendedItems.length }}
                        </Badge>
                    </div>

                    <div v-if="suggestionsLoading" class="space-y-1.5">
                        <Skeleton class="h-5 w-full" shimmer />
                        <Skeleton class="h-5 w-full" shimmer />
                    </div>

                    <div v-else-if="recommendedItems.length === 0">
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'radio.analytics.classification_modal.no_recommendations',
                                )
                            }}
                        </p>
                    </div>

                    <div
                        v-else
                        class="flex max-h-44 flex-col gap-1 overflow-y-auto"
                    >
                        <div
                            v-for="item in recommendedItems"
                            :key="itemKey(item)"
                            class="flex items-center justify-between gap-3 rounded-md border border-border bg-background/60 px-2.5 py-1.5"
                        >
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-xs font-medium text-foreground"
                                >
                                    {{ item.title }}
                                </p>
                                <p
                                    class="truncate text-[10px] text-muted-foreground"
                                >
                                    {{ item.artist }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <Badge
                                    variant="outline"
                                    class="text-[10px]"
                                    :class="
                                        item.suggested_type === 'song'
                                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500'
                                            : 'border-amber-500/30 bg-amber-500/10 text-amber-500'
                                    "
                                >
                                    {{
                                        contentTypeTitle(
                                            item.suggested_type ?? '',
                                        )
                                    }}
                                </Badge>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="h-6 px-2 text-[10px] font-medium"
                                    :disabled="
                                        recategorizingItem === itemKey(item)
                                    "
                                    @click="
                                        recategorizeItem(
                                            item,
                                            item.suggested_type ?? '',
                                        )
                                    "
                                >
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.apply',
                                        )
                                    }}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    class="h-6 px-2 text-[10px] font-medium text-muted-foreground hover:text-foreground"
                                    @click="ignoreSuggestion(item)"
                                >
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.ignore',
                                        )
                                    }}
                                </Button>
                            </div>
                        </div>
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
                                <th class="w-10 px-3 py-2 text-center">#</th>
                                <th class="min-w-[180px] px-3 py-2 font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_title',
                                        )
                                    }}
                                </th>
                                <th class="min-w-[120px] px-3 py-2 font-medium">
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_artist',
                                        )
                                    }}
                                </th>
                                <th
                                    class="w-20 px-3 py-2 text-center font-medium"
                                >
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_plays',
                                        )
                                    }}
                                </th>
                                <th
                                    class="w-40 px-3 py-2 font-medium whitespace-nowrap"
                                >
                                    {{
                                        $t(
                                            'radio.analytics.classification_modal.table_last_played',
                                        )
                                    }}
                                </th>
                                <th
                                    class="w-48 px-3 py-2 text-right font-medium whitespace-nowrap"
                                >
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
                                    <div class="flex flex-col gap-1">
                                        <span>{{ item.title }}</span>

                                        <!-- Bidirectional Catalog Suggestion Badges & Quick Action -->
                                        <div
                                            v-if="suggestionsLoading"
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <Skeleton
                                                class="h-4 w-32"
                                                shimmer
                                            />
                                        </div>
                                        <div
                                            v-else-if="
                                                item.catalog_match_found !==
                                                    null &&
                                                item.suggested_type &&
                                                item.suggested_type !==
                                                    item.content_type &&
                                                !isSuggestionIgnored(item)
                                            "
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <Badge
                                                v-if="
                                                    item.suggested_type ===
                                                    'ad_spot'
                                                "
                                                variant="outline"
                                                class="gap-1 border-amber-500/30 bg-amber-500/10 text-[10px] text-amber-500"
                                            >
                                                <AlertTriangle class="size-3" />
                                                {{
                                                    $t(
                                                        'radio.analytics.classification_modal.suggested_non_song',
                                                    )
                                                }}
                                            </Badge>
                                            <Badge
                                                v-else-if="
                                                    item.suggested_type ===
                                                    'song'
                                                "
                                                variant="outline"
                                                class="gap-1 border-emerald-500/30 bg-emerald-500/10 text-[10px] text-emerald-500"
                                            >
                                                <Music class="size-3" />
                                                {{
                                                    $t(
                                                        'radio.analytics.classification_modal.suggested_song',
                                                    )
                                                }}
                                            </Badge>

                                            <Button
                                                v-if="item.suggested_type"
                                                size="sm"
                                                variant="outline"
                                                class="h-5 px-1.5 text-[10px] font-medium"
                                                :class="
                                                    item.suggested_type ===
                                                    'song'
                                                        ? 'border-emerald-500/30 text-emerald-500 hover:text-emerald-600'
                                                        : 'border-amber-500/30 text-amber-500 hover:text-amber-600'
                                                "
                                                @click="
                                                    recategorizeItem(
                                                        item,
                                                        item.suggested_type,
                                                    )
                                                "
                                            >
                                                {{
                                                    $t(
                                                        'radio.analytics.classification_modal.accept_suggestion',
                                                    )
                                                }}
                                            </Button>

                                            <Button
                                                v-if="item.suggested_type"
                                                size="sm"
                                                variant="ghost"
                                                class="h-5 px-1.5 text-[10px] font-medium text-muted-foreground hover:text-foreground"
                                                @click="ignoreSuggestion(item)"
                                            >
                                                {{
                                                    $t(
                                                        'radio.analytics.classification_modal.ignore_suggestion',
                                                    )
                                                }}
                                            </Button>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-muted-foreground">
                                    {{ item.artist }}
                                </td>
                                <td
                                    class="px-3 py-2 text-center font-mono font-semibold"
                                >
                                    {{ item.play_count }}
                                </td>
                                <td
                                    class="px-3 py-2 whitespace-nowrap text-muted-foreground"
                                >
                                    {{
                                        item.last_played
                                            ? new Date(
                                                  item.last_played,
                                              ).toLocaleString()
                                            : '—'
                                    }}
                                </td>
                                <td
                                    class="px-3 py-2 text-right whitespace-nowrap"
                                >
                                    <Select
                                        :model-value="item.content_type"
                                        :disabled="
                                            recategorizingItem === itemKey(item)
                                        "
                                        @update:model-value="
                                            (val) =>
                                                recategorizeItem(
                                                    item,
                                                    String(val),
                                                )
                                        "
                                    >
                                        <SelectTrigger
                                            class="h-7 w-[150px] justify-between text-[11px]"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="opt in contentTypeOptions"
                                                :key="opt.value"
                                                :value="opt.value"
                                            >
                                                {{
                                                    $t(
                                                        `radio.analytics.${opt.label}`,
                                                    )
                                                }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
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

                <!-- Footer with Pagination & Action Controls -->
                <div
                    class="flex flex-col gap-2.5 border-t border-border/40 pt-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <span
                        class="text-xs whitespace-nowrap text-muted-foreground"
                    >
                        {{
                            $t(
                                'radio.analytics.classification_modal.item_count',
                                {
                                    count: totalItems,
                                },
                            )
                        }}
                    </span>

                    <div
                        v-if="lastPage > 1"
                        class="flex shrink-0 items-center gap-2"
                    >
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-7 text-xs"
                            :disabled="currentPage <= 1 || loading"
                            @click="fetchItems(currentPage - 1)"
                        >
                            {{
                                $t('radio.analytics.classification_modal.prev')
                            }}
                        </Button>

                        <span
                            class="text-xs font-medium whitespace-nowrap text-foreground"
                        >
                            {{
                                $t(
                                    'radio.analytics.classification_modal.page_x_of_y',
                                    {
                                        current: currentPage,
                                        last: lastPage,
                                    },
                                )
                            }}
                        </span>

                        <Button
                            variant="outline"
                            size="sm"
                            class="h-7 text-xs"
                            :disabled="currentPage >= lastPage || loading"
                            @click="fetchItems(currentPage + 1)"
                        >
                            {{
                                $t('radio.analytics.classification_modal.next')
                            }}
                        </Button>
                    </div>

                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-7 shrink-0 text-xs"
                        @click="emit('close')"
                    >
                        {{ $t('radio.analytics.classification_modal.close') }}
                    </Button>
                </div>
            </div>
        </DialogContent>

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
    </Dialog>
</template>
