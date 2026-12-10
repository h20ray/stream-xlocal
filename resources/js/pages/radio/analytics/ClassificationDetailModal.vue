<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { recategorize } from '@/routes/admin/radio/analytics';
import ClassificationFilterBar from './ClassificationFilterBar.vue';
import ClassificationTable from './ClassificationTable.vue';
import TrackMergeDialog from './TrackMergeDialog.vue';

interface Item {
    title: string;
    artist: string | null;
    content_type: string;
    play_count: number;
    last_played: string | null;
    catalog_match_found: boolean | null;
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
const suggestionsLoading = ref(false);

let fetchRequestId = 0;

const currentPage = ref(1);
const lastPage = ref(1);
const totalItems = ref(0);
const totalSuggestionsCount = ref(0);

const selectedItems = ref<Item[]>([]);
const isMergeModalOpen = ref(false);

const showRecommendations = ref(false);
const ignoredSuggestions = ref<Set<string>>(new Set());

function ignoreSuggestion(item: Item): void {
    ignoredSuggestions.value.add(itemKey(item));
}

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
    return `${item.artist || ''}|${item.title}|${item.content_type}`;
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

function contentTypeTitle(value: string): string {
    return contentTypeTitles[value] || value;
}

// While resetting state on open we force showRecommendations to false. Suppress
// the toggle watcher for that tick so the reset does not also fire a fetch —
// otherwise the open-reset and the toggle each issue fetchItems(1) concurrently.
let isResettingOnOpen = false;

watch(
    () => [props.isOpen, props.contentType],
    async ([open]) => {
        if (open) {
            searchQuery.value = '';
            selectedItems.value = [];
            showRecommendations.value = false;
            ignoredSuggestions.value.clear();
            currentPage.value = 1;
            totalSuggestionsCount.value = 0;
            isResettingOnOpen = true;
            await nextTick();
            isResettingOnOpen = false;
            fetchItems(1);
        }
    },
);

watch(
    () => showRecommendations.value,
    () => {
        if (isResettingOnOpen) {
            return;
        }

        currentPage.value = 1;
        fetchItems(1);
    },
);

async function fetchItems(page = 1): Promise<void> {
    const requestId = ++fetchRequestId;
    loading.value = true;
    suggestionsLoading.value = false;

    try {
        const queryParams = new URLSearchParams({
            type: props.contentType,
            page: page.toString(),
        });

        if (showRecommendations.value) {
            queryParams.set('only_suggestions', '1');
        }

        if (searchQuery.value.trim()) {
            queryParams.set('search', searchQuery.value.trim());
        }

        const res = await fetch(
            `/admin/radio/analytics/classification-items?${queryParams.toString()}`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );

        if (requestId !== fetchRequestId) {
            return;
        }

        if (!res.ok) {
            throw new Error(`Failed to load items: HTTP ${res.status}`);
        }

        const json = await res.json();
        items.value = json.data || [];
        currentPage.value = json.current_page || 1;
        lastPage.value = json.last_page || 1;
        totalItems.value = json.total || 0;

        if (typeof json.total_suggestions_count === 'number') {
            totalSuggestionsCount.value = json.total_suggestions_count;
        }

        fetchSuggestions(page, requestId, queryParams.get('search'));
    } catch (e) {
        if (requestId === fetchRequestId) {
            console.error('Failed to fetch items:', e);
            items.value = [];
        }
    } finally {
        if (requestId === fetchRequestId) {
            loading.value = false;
        }
    }
}

async function fetchSuggestions(
    page: number,
    requestId: number,
    search: string | null,
): Promise<void> {
    suggestionsLoading.value = true;

    try {
        const queryParams = new URLSearchParams({
            type: props.contentType,
            page: page.toString(),
        });

        if (search) {
            queryParams.set('search', search);
        }

        const res = await fetch(
            `/admin/radio/analytics/classification-suggestions?${queryParams.toString()}`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );

        if (requestId !== fetchRequestId || !res.ok) {
            return;
        }

        const json = await res.json();

        // A newer fetch may have started while the body was being read — do not
        // let this stale response overwrite the count or merge items.
        if (requestId !== fetchRequestId) {
            return;
        }

        if (typeof json.total_suggestions_count === 'number') {
            totalSuggestionsCount.value = json.total_suggestions_count;
        }

        if (!Array.isArray(json.suggestions)) {
            return;
        }

        const suggestionsMap = new Map<
            string,
            {
                catalog_match_found: boolean;
                suggested_type: string | null;
                matched_track_name: string | null;
            }
        >();

        for (const sug of json.suggestions) {
            const key = `${sug.artist}|${sug.title}`;
            suggestionsMap.set(key, {
                catalog_match_found: sug.catalog_match_found,
                suggested_type: sug.suggested_type,
                matched_track_name: sug.matched_track_name,
            });
        }

        items.value = items.value.map((item) => {
            const match = suggestionsMap.get(`${item.artist}|${item.title}`);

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
    } catch (e) {
        if (requestId === fetchRequestId) {
            console.error('Failed to fetch suggestions:', e);
        }
    } finally {
        if (requestId === fetchRequestId) {
            suggestionsLoading.value = false;
        }
    }
}

function handleToggleSelect(item: Item): void {
    const key = itemKey(item);
    const index = selectedItems.value.findIndex((i) => itemKey(i) === key);

    if (index > -1) {
        selectedItems.value.splice(index, 1);
    } else {
        selectedItems.value.push(item);
    }
}

function handleToggleSelectAll(): void {
    const allSelected =
        items.value.length > 0 &&
        items.value.every((item) =>
            selectedItems.value.some((i) => itemKey(i) === itemKey(item)),
        );

    if (allSelected) {
        selectedItems.value = [];
    } else {
        selectedItems.value = [...items.value];
    }
}

async function handleReclassify(item: Item, newType: string): Promise<void> {
    if (newType === item.content_type) {
        return;
    }

    const key = itemKey(item);
    recategorizingItem.value = key;

    try {
        const csrfToken =
            (
                document.querySelector(
                    'meta[name="csrf-token"]',
                ) as HTMLMetaElement
            )?.content || '';

        const res = await fetch(recategorize.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                title: item.title,
                artist: item.artist ?? '',
                new_type: newType,
            }),
        });

        if (!res.ok) {
            throw new Error(`Failed to recategorize: HTTP ${res.status}`);
        }

        items.value = items.value.filter((i) => itemKey(i) !== key);
        emit('updated');
    } catch (e) {
        console.error('Failed to recategorize metadata:', e);
    } finally {
        recategorizingItem.value = null;
    }
}

function handleMerged(): void {
    isMergeModalOpen.value = false;
    selectedItems.value = [];
    fetchItems(currentPage.value);
    emit('updated');
}
</script>

<template>
    <Dialog :open="isOpen" @update:open="(val) => !val && emit('close')">
        <DialogContent
            class="flex max-h-[90vh] w-full flex-col overflow-hidden sm:max-w-4xl lg:max-w-5xl"
        >
            <DialogHeader class="shrink-0">
                <DialogTitle>
                    {{ contentTypeTitle(contentType) }} —
                    {{ $t('radio.analytics.classified_items') }}
                </DialogTitle>
                <DialogDescription>
                    {{ $t('radio.analytics.classified_items_desc') }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="flex min-h-0 flex-1 flex-col space-y-4 overflow-hidden pt-2"
            >
                <ClassificationFilterBar
                    v-model:search-query="searchQuery"
                    v-model:show-recommendations="showRecommendations"
                    :recommended-count="totalSuggestionsCount"
                    :selected-count="selectedItems.length"
                    :content-type="contentType"
                    class="shrink-0"
                    @search="fetchItems(1)"
                    @open-merge="isMergeModalOpen = true"
                />

                <ClassificationTable
                    :items="items"
                    :loading="loading"
                    :suggestions-loading="suggestionsLoading"
                    :selected-items="selectedItems"
                    :content-type="contentType"
                    :recategorizing-item="recategorizingItem"
                    :current-page="currentPage"
                    :last-page="lastPage"
                    :total-items="totalItems"
                    :content-type-options="contentTypeOptions"
                    class="min-h-0 flex-1"
                    @toggle-select="handleToggleSelect"
                    @toggle-select-all="handleToggleSelectAll"
                    @change-type="handleReclassify"
                    @ignore-suggestion="ignoreSuggestion"
                    @change-page="(p) => fetchItems(p)"
                />
            </div>

            <!-- Merge Dialog Modal -->
            <TrackMergeDialog
                :is-open="isMergeModalOpen"
                :selected-items="selectedItems"
                @close="isMergeModalOpen = false"
                @merged="handleMerged"
            />
        </DialogContent>
    </Dialog>
</template>
