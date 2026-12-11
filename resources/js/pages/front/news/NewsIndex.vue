<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import NewsPageShell from './components/NewsPageShell.vue';
import NewsPagination from './components/NewsPagination.vue';
import NewsPostCard from './components/NewsPostCard.vue';
import NewsPostList from './components/NewsPostList.vue';
import NewsSearchForm from './components/NewsSearchForm.vue';
import type {
    NewsPaginated,
    NewsPostCardData,
    NewsSeoProps,
    NewsStation,
} from './types';

const props = defineProps<{
    station: NewsStation;
    featured: NewsPostCardData[];
    posts: NewsPaginated;
    search: string;
    seo: NewsSeoProps;
}>();

const leadPost = computed(() => props.featured[0] ?? null);
const sidePosts = computed(() => props.featured.slice(1));
</script>

<template>
    <Head :title="seo.title" />

    <NewsPageShell :station="station">
        <div
            class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold text-foreground sm:text-3xl">
                    {{
                        search
                            ? $t('news_public.search_results', {
                                  query: search,
                              })
                            : $t('news_public.latest_news')
                    }}
                </h1>
                <p v-if="search" class="mt-1 text-sm text-muted-foreground">
                    {{
                        $t('news_public.results_count', { count: posts.total })
                    }}
                </p>
            </div>
            <NewsSearchForm :action="station.news_url" :search="search" />
        </div>

        <section
            v-if="leadPost"
            class="mb-10 grid gap-5 lg:grid-cols-3"
            :aria-label="$t('news_public.featured')"
        >
            <NewsPostCard
                :post="leadPost"
                variant="featured"
                class="lg:col-span-2"
            />
            <div v-if="sidePosts.length" class="flex flex-col gap-4">
                <NewsPostCard
                    v-for="post in sidePosts"
                    :key="post.id"
                    :post="post"
                    variant="compact"
                />
            </div>
        </section>

        <NewsPostList
            :posts="posts.data"
            :empty-text="
                search
                    ? $t('news_public.no_results')
                    : $t('news_public.no_posts')
            "
        />

        <NewsPagination :posts="posts" />
    </NewsPageShell>
</template>
