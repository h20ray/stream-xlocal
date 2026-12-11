<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import NewsPageShell from './components/NewsPageShell.vue';
import NewsPagination from './components/NewsPagination.vue';
import NewsPostList from './components/NewsPostList.vue';
import type {
    NewsPaginated,
    NewsSeoProps,
    NewsStation,
    NewsTermLink,
} from './types';

defineProps<{
    station: NewsStation;
    taxonomy: NewsTermLink & { type: 'category' | 'tag' };
    posts: NewsPaginated;
    seo: NewsSeoProps;
}>();
</script>

<template>
    <Head :title="seo.title" />

    <NewsPageShell :station="station">
        <div class="mb-6">
            <p
                class="news-accent-text text-xs font-semibold tracking-wide uppercase"
            >
                {{
                    taxonomy.type === 'category'
                        ? $t('news_public.category')
                        : $t('news_public.tag')
                }}
            </p>
            <h1 class="mt-1 text-2xl font-bold text-foreground sm:text-3xl">
                <template v-if="taxonomy.type === 'tag'">#</template
                >{{ taxonomy.name }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ $t('news_public.results_count', { count: posts.total }) }}
            </p>
        </div>

        <NewsPostList
            :posts="posts.data"
            :empty-text="$t('news_public.no_posts')"
        />

        <NewsPagination :posts="posts" />
    </NewsPageShell>
</template>
