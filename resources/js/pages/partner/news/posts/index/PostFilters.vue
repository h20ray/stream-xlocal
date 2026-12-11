<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';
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

function monthLabel(month: string): string {
    const [year, monthNumber] = month.split('-').map(Number);

    return new Date(year, monthNumber - 1, 1).toLocaleDateString(undefined, {
        month: 'long',
        year: 'numeric',
    });
}

function apply(): void {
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
            <label for="news-filter-month" class="sr-only">{{
                $t('news_admin.posts.filter_month')
            }}</label>
            <select
                id="news-filter-month"
                v-model="state.month"
                class="h-11 rounded border border-white/20 bg-gray-900 px-2 text-base text-white"
            >
                <option value="">{{ $t('news_admin.posts.all_dates') }}</option>
                <option v-for="month in months" :key="month" :value="month">
                    {{ monthLabel(month) }}
                </option>
            </select>
            <label for="news-filter-category" class="sr-only">{{
                $t('news_admin.posts.filter_category')
            }}</label>
            <select
                id="news-filter-category"
                v-model="state.category"
                class="h-11 max-w-60 rounded border border-white/20 bg-gray-900 px-2 text-base text-white"
            >
                <option value="">
                    {{ $t('news_admin.posts.all_categories') }}
                </option>
                <option
                    v-for="category in categories"
                    :key="category.id"
                    :value="category.id"
                >
                    {{ '— '.repeat(category.depth) + category.name }}
                </option>
            </select>
            <button
                type="submit"
                class="min-h-11 rounded border border-white/30 px-4 font-semibold text-white hover:bg-white/10"
            >
                {{ $t('news_admin.posts.filter') }}
            </button>
        </div>
        <div class="flex gap-2">
            <label for="news-search" class="sr-only">{{
                $t('news_admin.posts.search_label')
            }}</label>
            <input
                id="news-search"
                v-model="state.search"
                type="search"
                class="h-11 min-w-0 flex-1 rounded border border-white/20 bg-white px-3 text-base text-gray-900 lg:w-64"
                :placeholder="$t('news_admin.posts.search_placeholder')"
            />
            <button
                type="submit"
                class="min-h-11 rounded border border-white/30 px-4 font-semibold text-white hover:bg-white/10"
            >
                {{ $t('news_admin.posts.search_button') }}
            </button>
        </div>
    </form>
</template>
