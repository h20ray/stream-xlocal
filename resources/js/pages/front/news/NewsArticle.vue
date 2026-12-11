<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, UserRound } from '@lucide/vue';
import NewsArticleBody from './components/NewsArticleBody.vue';
import NewsPageShell from './components/NewsPageShell.vue';
import NewsPostCard from './components/NewsPostCard.vue';
import NewsShareButtons from './components/NewsShareButtons.vue';
import type {
    NewsArticleData,
    NewsPostCardData,
    NewsSeoProps,
    NewsStation,
} from './types';

defineProps<{
    station: NewsStation;
    post: NewsArticleData;
    related: NewsPostCardData[];
    seo: NewsSeoProps;
}>();
</script>

<template>
    <Head :title="seo.title" />

    <NewsPageShell :station="station">
        <article class="mx-auto max-w-3xl">
            <nav
                class="mb-4 flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
                :aria-label="$t('news_public.breadcrumb')"
            >
                <Link :href="station.news_url" class="hover:underline">
                    {{ $t('news_public.news') }}
                </Link>
                <template v-if="post.categories[0]">
                    <ChevronRight class="size-3" />
                    <Link
                        :href="post.categories[0].url"
                        class="news-accent-text font-semibold hover:underline"
                    >
                        {{ post.categories[0].name }}
                    </Link>
                </template>
            </nav>

            <h1
                class="text-3xl leading-tight font-extrabold text-foreground sm:text-4xl"
            >
                {{ post.title }}
            </h1>

            <p
                v-if="post.excerpt"
                class="mt-4 text-lg leading-relaxed text-muted-foreground"
            >
                {{ post.excerpt }}
            </p>

            <div
                class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-y border-border/60 py-3 text-sm text-muted-foreground"
            >
                <span
                    v-if="post.author"
                    class="inline-flex items-center gap-1.5 font-medium text-foreground"
                >
                    <UserRound class="size-4" />
                    {{ post.author }}
                </span>
                <time
                    v-if="post.published_at_label"
                    :datetime="post.published_at ?? undefined"
                >
                    {{ post.published_at_label }}
                </time>
            </div>

            <figure v-if="post.image_url" class="-mx-4 mt-6 sm:mx-0">
                <img
                    :src="post.image_url"
                    :alt="post.title"
                    class="aspect-[16/9] w-full bg-muted object-cover sm:rounded-2xl"
                />
            </figure>

            <NewsArticleBody :html="post.body" class="mt-8" />

            <div
                v-if="post.categories.length || post.tags.length"
                class="mt-10 flex flex-wrap gap-2"
            >
                <Link
                    v-for="category in post.categories"
                    :key="`c-${category.slug}`"
                    :href="category.url"
                    class="news-accent-bg rounded-full px-3 py-1 text-xs font-semibold text-white hover:opacity-90"
                >
                    {{ category.name }}
                </Link>
                <Link
                    v-for="tag in post.tags"
                    :key="`t-${tag.slug}`"
                    :href="tag.url"
                    class="rounded-full border border-border px-3 py-1 text-xs font-medium text-muted-foreground hover:bg-accent"
                >
                    #{{ tag.name }}
                </Link>
            </div>

            <div class="mt-8 border-t border-border/60 pt-6">
                <NewsShareButtons
                    :url="post.canonical_url"
                    :title="post.title"
                />
            </div>
        </article>

        <section v-if="related.length" class="mx-auto mt-14 max-w-5xl">
            <h2 class="mb-4 text-xl font-bold text-foreground">
                {{ $t('news_public.related') }}
            </h2>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <NewsPostCard
                    v-for="item in related"
                    :key="item.id"
                    :post="item"
                />
            </div>
        </section>
    </NewsPageShell>
</template>
