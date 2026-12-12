<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { edit as editPost } from '@/routes/partner/news/posts';
import type { NewsPostStatus, NewsStation } from '../types';

defineProps<{
    station: NewsStation;
    post: {
        id: number;
        title: string;
        body: string;
        excerpt: string | null;
        status: NewsPostStatus;
        status_label: string;
        featured_image_url: string | null;
        author: string | null;
        categories: string[];
        published_at: string | null;
        public_url: string | null;
    };
}>();
</script>

<template>
    <Head :title="post.title || $t('news_admin.posts.untitled')" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-500/30 bg-amber-500/10 p-4 text-base text-amber-700 dark:text-amber-300"
        >
            <span>
                {{ $t('news_admin.preview.banner') }}
                <strong>{{ post.status_label }}</strong>
            </span>
            <div class="flex flex-wrap gap-4">
                <Link
                    :href="
                        editPost.url({
                            newsStation: station.id,
                            newsPost: post.id,
                        })
                    "
                    class="font-semibold text-primary underline underline-offset-4"
                >
                    {{ $t('news_admin.preview.back') }}
                </Link>
                <a
                    v-if="post.public_url"
                    :href="post.public_url"
                    target="_blank"
                    rel="noopener"
                    class="font-semibold text-primary underline underline-offset-4"
                >
                    {{ $t('news_admin.preview.view_live') }}
                </a>
            </div>
        </div>

        <article
            class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm sm:p-8"
        >
            <p
                v-if="post.categories.length"
                class="text-sm font-semibold tracking-wide text-primary uppercase"
            >
                {{ post.categories.join(', ') }}
            </p>
            <h1 class="mt-2 text-3xl leading-tight font-bold">
                {{ post.title || $t('news_admin.posts.untitled') }}
            </h1>
            <p class="mt-2 text-sm text-muted-foreground">
                <span v-if="post.author">{{ post.author }}</span>
                <span v-if="post.published_at">
                    · {{ new Date(post.published_at).toLocaleString() }}
                </span>
            </p>
            <img
                v-if="post.featured_image_url"
                :src="post.featured_image_url"
                :alt="post.title"
                class="mt-5 w-full rounded"
            />
            <!-- Body is sanitized server-side by NewsHtmlSanitizer on every save. -->
            <div class="news-preview-body mt-6" v-html="post.body" />
        </article>
    </div>
</template>

<style scoped>
.news-preview-body {
    font-size: 1.125rem;
    line-height: 1.75;
}

.news-preview-body :deep(> * + *) {
    margin-top: 1em;
}

.news-preview-body :deep(h2) {
    font-size: 1.6rem;
    font-weight: 700;
}

.news-preview-body :deep(h3) {
    font-size: 1.35rem;
    font-weight: 700;
}

.news-preview-body :deep(ul) {
    list-style: disc;
    padding-left: 1.5rem;
}

.news-preview-body :deep(ol) {
    list-style: decimal;
    padding-left: 1.5rem;
}

.news-preview-body :deep(blockquote) {
    border-left: 4px solid var(--border);
    color: var(--muted-foreground);
    padding-left: 1rem;
    font-style: italic;
}

.news-preview-body :deep(a) {
    color: var(--primary);
    text-decoration: underline;
}

.news-preview-body :deep(img),
.news-preview-body :deep(iframe) {
    max-width: 100%;
}
</style>
