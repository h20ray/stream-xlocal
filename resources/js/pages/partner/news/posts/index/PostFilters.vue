<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, watch } from 'vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as postsIndex } from '@/routes/partner/news/posts';
import type { NewsCategoryNode } from '../../types';

const props = defineProps<{
    stationId: number;
    filters: {
        status: string;
        search: string;
        category: number | null;
        month: string | null;
    };
    categories: NewsCategoryNode[];
    months: string[];
}>();

const state = reactive({
    search: props.filters.search,
    category: props.filters.category ?? '',
    month: props.filters.month ?? '',
});

const ALL = 'all';

// Reka Select needs non-empty string values; keep state's '' = "all" shape.
const monthValue = computed<string>({
    get: () => state.month || ALL,
    set: (value) => {
        state.month = value === ALL ? '' : value;
        apply();
    },
});

const categoryValue = computed<string>({
    get: () => (state.category === '' ? ALL : String(state.category)),
    set: (value) => {
        state.category = value === ALL ? '' : Number(value);
        apply();
    },
});

function monthLabel(month: string): string {
    const [year, monthNumber] = month.split('-').map(Number);

    return new Date(year, monthNumber - 1, 1).toLocaleDateString(undefined, {
        month: 'long',
        year: 'numeric',
    });
}

// Everything applies by itself: filters on change, search after a short
// typing pause (Enter applies at once).
const SEARCH_DELAY_MS = 400;
let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => state.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(apply, SEARCH_DELAY_MS);
    },
);

onBeforeUnmount(() => clearTimeout(searchTimer));

function apply(): void {
    clearTimeout(searchTimer);

    const query: Record<string, string | number> = {};

    if (props.filters.status !== 'all') {
        query.status = props.filters.status;
    }

    if (state.search.trim()) {
        query.search = state.search.trim();
    }

    if (state.category) {
        query.category = state.category;
    }

    if (state.month) {
        query.month = state.month;
    }

    router.get(
        postsIndex.url(props.stationId, { query }),
        {},
        {
            preserveScroll: true,
            // Keep the search box (and its focus) while results refresh.
            preserveState: true,
            replace: true,
        },
    );
}
</script>

<template>
    <form
        class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
        @submit.prevent="apply"
    >
        <div class="flex flex-wrap gap-2">
            <Label for="news-filter-month" class="sr-only">{{
                $t('news_admin.posts.filter_month')
            }}</Label>
            <Select v-model="monthValue">
                <SelectTrigger
                    id="news-filter-month"
                    class="h-11 min-w-44 md:text-base"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL" class="text-base">
                        {{ $t('news_admin.posts.all_dates') }}
                    </SelectItem>
                    <SelectItem
                        v-for="month in months"
                        :key="month"
                        :value="month"
                        class="text-base"
                    >
                        {{ monthLabel(month) }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <Label for="news-filter-category" class="sr-only">{{
                $t('news_admin.posts.filter_category')
            }}</Label>
            <Select v-model="categoryValue">
                <SelectTrigger
                    id="news-filter-category"
                    class="h-11 max-w-60 min-w-44 md:text-base"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem :value="ALL" class="text-base">
                        {{ $t('news_admin.posts.all_categories') }}
                    </SelectItem>
                    <SelectItem
                        v-for="category in categories"
                        :key="category.id"
                        :value="String(category.id)"
                        class="text-base"
                    >
                        {{ '— '.repeat(category.depth) + category.name }}
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>
        <div class="flex gap-2">
            <Label for="news-search" class="sr-only">{{
                $t('news_admin.posts.search_label')
            }}</Label>
            <Input
                id="news-search"
                v-model="state.search"
                type="search"
                class="h-11 min-w-0 flex-1 md:text-base lg:w-64"
                :placeholder="$t('news_admin.posts.search_placeholder')"
            />
        </div>
    </form>
</template>
