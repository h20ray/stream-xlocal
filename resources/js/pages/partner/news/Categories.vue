<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import CategoryForm from './categories/CategoryForm.vue';
import CategoryTable from './categories/CategoryTable.vue';
import type { NewsCategoryNode, NewsStation, NewsViewer } from './types';

defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    categories: NewsCategoryNode[];
}>();
</script>

<template>
    <Head :title="$t('news_admin.categories_page.title')" />

    <div class="space-y-6">
        <AdminPageHeader
            :title="$t('news_admin.categories_page.title')"
            :description="$t('news_admin.categories_page.subtitle')"
        />

        <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
            <CategoryForm :station-id="station.id" :categories="categories" />
            <CategoryTable :station-id="station.id" :categories="categories" />
        </div>
    </div>
</template>
