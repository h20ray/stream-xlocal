<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { create as createPost } from '@/routes/partner/news/posts';
import type {
    NewsCategoryNode,
    NewsStation,
    NewsStatusCounts,
    NewsViewer,
} from '../types';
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
    counts: NewsStatusCounts;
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

    <div class="space-y-6">
        <AdminPageHeader
            :title="$t('news_admin.posts.title')"
            :description="$t('news_admin.posts.subtitle')"
        >
            <template #actions>
                <Button as-child>
                    <Link :href="createPost.url(station.id)">
                        <Plus />
                        {{ $t('news_admin.posts.add_new') }}
                    </Link>
                </Button>
            </template>
        </AdminPageHeader>

        <Card class="gap-0 overflow-hidden py-0">
            <PostStatusTabs
                class="border-b px-2"
                :station-id="station.id"
                :current="filters.status"
                :counts="counts"
            />

            <PostFilters
                class="border-b p-4"
                :station-id="station.id"
                :filters="filters"
                :categories="categories"
                :months="months"
            />

            <PostTable
                :station-id="station.id"
                :rows="posts.data"
                :current-status="filters.status"
                :has-filters="
                    Boolean(filters.search || filters.category || filters.month)
                "
            />

            <AdminTablePagination
                class="border-t px-4 py-3"
                :links="posts.links"
                :label="
                    $t('news_admin.posts.items', { count: posts.meta.total })
                "
            />
        </Card>
    </div>
</template>
