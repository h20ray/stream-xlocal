<script setup lang="ts">
import { Lightbulb, Loader2, Music } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';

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
    items: Item[];
    loading: boolean;
    suggestionsLoading: boolean;
    selectedItems: Item[];
    contentType: string;
    recategorizingItem: string | null;
    currentPage: number;
    lastPage: number;
    totalItems: number;
    contentTypeOptions: Array<{ value: string; label: string }>;
}>();

const emit = defineEmits<{
    (e: 'toggleSelect', item: Item): void;
    (e: 'toggleSelectAll'): void;
    (e: 'changeType', item: Item, newType: string): void;
    (e: 'ignoreSuggestion', item: Item): void;
    (e: 'changePage', page: number): void;
}>();

function itemKey(item: Item): string {
    return `${item.artist || ''}|${item.title}|${item.content_type}`;
}

function isSelected(item: Item): boolean {
    return props.selectedItems.some((i) => itemKey(i) === itemKey(item));
}

function isAllSelected(): boolean {
    return (
        props.items.length > 0 && props.items.every((item) => isSelected(item))
    );
}

function formatDate(dateStr: string | null): string {
    if (!dateStr) {
        return '—';
    }

    try {
        return new Date(dateStr).toLocaleString();
    } catch {
        return dateStr;
    }
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col space-y-3">
        <div
            class="min-h-0 flex-1 overflow-auto rounded-lg border border-border bg-card"
        >
            <table class="w-full text-left text-sm">
                <thead
                    class="sticky top-0 z-10 bg-muted/90 text-xs font-semibold text-muted-foreground shadow-xs backdrop-blur-sm"
                >
                    <tr>
                        <th
                            v-if="contentType === 'song'"
                            class="w-10 px-3 py-3 text-center"
                        >
                            <Checkbox
                                :key="
                                    isAllSelected()
                                        ? 'sel-all-on'
                                        : 'sel-all-off'
                                "
                                :checked="isAllSelected()"
                                @update:checked="emit('toggleSelectAll')"
                            />
                        </th>
                        <th class="min-w-[240px] px-4 py-3">
                            {{ $t('radio.analytics.track_info') }}
                        </th>
                        <th class="w-20 px-4 py-3 text-center">
                            {{ $t('radio.analytics.plays') }}
                        </th>
                        <th class="min-w-[160px] px-4 py-3 whitespace-nowrap">
                            {{ $t('radio.analytics.last_played') }}
                        </th>
                        <th class="w-40 px-4 py-3 text-right">
                            {{ $t('radio.analytics.reclassify') }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-if="loading">
                        <td
                            :colspan="contentType === 'song' ? 5 : 4"
                            class="px-4 py-12 text-center text-muted-foreground"
                        >
                            <Loader2
                                class="mx-auto size-6 animate-spin text-primary"
                            />
                            <span class="mt-2 block text-xs">{{
                                $t('common.states.loading')
                            }}</span>
                        </td>
                    </tr>
                    <tr v-else-if="items.length === 0">
                        <td
                            :colspan="contentType === 'song' ? 5 : 4"
                            class="px-4 py-12 text-center text-muted-foreground"
                        >
                            <Music
                                class="mx-auto size-8 text-muted-foreground/40"
                            />
                            <p class="mt-2 text-sm">
                                {{ $t('radio.analytics.no_items_found') }}
                            </p>
                        </td>
                    </tr>
                    <tr
                        v-for="item in items"
                        :key="itemKey(item)"
                        class="hover:bg-muted/30"
                        :class="{ 'bg-primary/5': isSelected(item) }"
                    >
                        <td
                            v-if="contentType === 'song'"
                            class="px-3 py-3 text-center"
                        >
                            <Checkbox
                                :key="
                                    isSelected(item)
                                        ? 'item-sel-on'
                                        : 'item-sel-off'
                                "
                                :checked="isSelected(item)"
                                @update:checked="emit('toggleSelect', item)"
                            />
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-foreground">
                                {{ item.title }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ item.artist }}
                            </div>

                            <!-- Smart Suggestion Badge (Async Hydrated) -->
                            <div
                                v-if="
                                    item.suggested_type &&
                                    item.suggested_type !== item.content_type
                                "
                                class="mt-1.5 flex items-center gap-2"
                            >
                                <Badge
                                    variant="outline"
                                    role="button"
                                    tabindex="0"
                                    :title="
                                        $t(
                                            'radio.analytics.classification_modal.accept_suggestion',
                                        )
                                    "
                                    :class="[
                                        'cursor-pointer border-amber-500/40 bg-amber-500/10 text-[10px] text-amber-600 transition-all select-none hover:border-amber-500/60 hover:bg-amber-500/20 active:scale-95 dark:text-amber-400',
                                        recategorizingItem === itemKey(item)
                                            ? 'pointer-events-none opacity-60'
                                            : '',
                                    ]"
                                    @click="
                                        emit(
                                            'changeType',
                                            item,
                                            item.suggested_type!,
                                        )
                                    "
                                    @keydown.enter="
                                        emit(
                                            'changeType',
                                            item,
                                            item.suggested_type!,
                                        )
                                    "
                                >
                                    <Loader2
                                        v-if="
                                            recategorizingItem === itemKey(item)
                                        "
                                        class="mr-1 size-3 animate-spin text-amber-500"
                                    />
                                    <Lightbulb
                                        v-else
                                        class="mr-1 size-3 text-amber-500"
                                    />
                                    {{ $t('radio.analytics.suggested_as') }}
                                    {{ item.suggested_type }}
                                </Badge>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="h-5 px-1.5 text-[10px] text-muted-foreground hover:text-foreground"
                                    @click="emit('ignoreSuggestion', item)"
                                >
                                    {{ $t('common.actions.dismiss') }}
                                </Button>
                            </div>
                            <div
                                v-else-if="
                                    suggestionsLoading &&
                                    item.catalog_match_found === null
                                "
                                class="mt-1"
                            >
                                <Skeleton class="h-4 w-28" />
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center font-mono text-xs">
                            {{ item.play_count }}
                        </td>
                        <td
                            class="px-4 py-3 text-xs whitespace-nowrap text-muted-foreground"
                        >
                            {{ formatDate(item.last_played) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Select
                                :model-value="item.content_type"
                                :disabled="recategorizingItem === itemKey(item)"
                                @update:model-value="
                                    (val) =>
                                        emit('changeType', item, val as string)
                                "
                            >
                                <SelectTrigger class="ml-auto w-36 shrink-0">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in contentTypeOptions"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ $t(`radio.analytics.${opt.label}`) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div
            v-if="lastPage > 1"
            class="flex shrink-0 items-center justify-between pt-1 text-xs text-muted-foreground"
        >
            <span>
                {{ $t('common.showing') }} {{ items.length }}
                {{ $t('common.of') }} {{ totalItems }}
            </span>
            <div class="flex items-center gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="currentPage === 1"
                    @click="emit('changePage', currentPage - 1)"
                >
                    {{ $t('common.previous') }}
                </Button>
                <span class="px-2 text-foreground"
                    >{{ currentPage }} / {{ lastPage }}</span
                >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="currentPage === lastPage"
                    @click="emit('changePage', currentPage + 1)"
                >
                    {{ $t('common.next') }}
                </Button>
            </div>
        </div>
    </div>
</template>
