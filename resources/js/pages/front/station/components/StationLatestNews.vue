<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import NewsPostCard from '../../news/components/NewsPostCard.vue';
import type { StationLatestNewsData } from '../../news/types';

defineProps<{
    news: StationLatestNewsData;
}>();
</script>

<template>
    <section>
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-foreground">
                {{ $t('news_public.latest_news') }}
            </h2>
            <Link
                :href="news.index_url"
                class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"
            >
                {{ $t('news_public.all_news') }}
                <ArrowRight class="size-4" />
            </Link>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <NewsPostCard
                v-for="post in news.posts"
                :key="post.id"
                :post="post"
            />
        </div>
    </section>
</template>
