<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { create as createPost } from '@/routes/partner/news/posts';
import type { NewsCategoryNode, NewsStation, NewsViewer } from '../types';
import PostFilters from './index/PostFilters.vue';
import PostStatusTabs from './index/PostStatusTabs.vue';
import PostTable from './index/PostTable.vue';
import type { PostRow } from './index/PostTable.vue';

defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    posts: {
        data: PostRow[];
        meta: {
            current_page: number;
            last_page: number;
            total: number;
            from: number | null;
            to: number | null;
        };
        links: { url: string | null; label: string; active: boolean }[];
    };
    counts: Record<string, number>;
    filters: {
        status: string;
        search: string;
        category: number | null;
        month: string | null;
    };
    categories: NewsCategoryNode[];
    months: string[];
}>();
</script>

<template>
    <Head :title="$t('news_admin.posts.title')" />

    <div class="space-y-5">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="text-2xl font-bold text-white">
                {{ $t('news_admin.posts.title') }}
            </h2>
            <Link
                :href="createPost.url(station.id)"
                class="inline-flex min-h-11 items-center rounded-md border border-blue-400 px-4 text-base font-semibold text-blue-200 hover:bg-blue-500/20"
            >
                {{ $t('news_admin.posts.add_new') }}
            </Link>
        </div>

        <PostStatusTabs
            :station-id="station.id"
            :current="filters.status"
            :counts="counts"
        />

        <PostFilters
            :station-id="station.id"
            :filters="filters"
            :categories="categories"
            :months="months"
        />

        <p class="text-sm text-white/60">
            {{ $t('news_admin.posts.items', { count: posts.meta.total }) }}
        </p>

        <PostTable
            :station-id="station.id"
            :rows="posts.data"
            :current-status="filters.status"
        />

        <AdminTablePagination
            :links="posts.links"
            :label="$t('news_admin.posts.items', { count: posts.meta.total })"
        />
    </div>
</template>
