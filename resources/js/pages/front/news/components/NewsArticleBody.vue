<script setup lang="ts">
defineProps<{
    html: string;
}>();
</script>

<template>
    <!-- Body HTML is sanitized server-side on save (NewsHtmlSanitizer). -->
    <!-- eslint-disable-next-line vue/no-v-html -->
    <div class="news-prose" v-html="html" />
</template>

<style scoped>
.news-prose {
    font-size: 1.0625rem;
    line-height: 1.8;
    color: var(--foreground);
    overflow-wrap: break-word;
}

@media (min-width: 640px) {
    .news-prose {
        font-size: 1.125rem;
    }
}

.news-prose :deep(> * + *) {
    margin-top: 1.25em;
}

.news-prose :deep(h2) {
    margin-top: 1.8em;
    font-size: 1.5em;
    font-weight: 700;
    line-height: 1.3;
}

.news-prose :deep(h3) {
    margin-top: 1.6em;
    font-size: 1.25em;
    font-weight: 700;
    line-height: 1.35;
}

.news-prose :deep(h4) {
    margin-top: 1.4em;
    font-weight: 700;
}

.news-prose :deep(a) {
    color: var(--news-accent-color, var(--primary));
    text-decoration: underline;
    text-underline-offset: 3px;
}

.news-prose :deep(strong) {
    font-weight: 700;
}

.news-prose :deep(ul) {
    list-style: disc;
    padding-left: 1.5em;
}

.news-prose :deep(ol) {
    list-style: decimal;
    padding-left: 1.5em;
}

.news-prose :deep(li + li) {
    margin-top: 0.4em;
}

.news-prose :deep(blockquote) {
    border-left: 4px solid var(--news-accent-color, var(--primary));
    padding-left: 1em;
    font-style: italic;
    color: var(--muted-foreground);
}

.news-prose :deep(img),
.news-prose :deep(video) {
    max-width: 100%;
    height: auto;
    border-radius: 0.75rem;
}

.news-prose :deep(figure) {
    margin-left: 0;
    margin-right: 0;
}

.news-prose :deep(figcaption) {
    margin-top: 0.5em;
    font-size: 0.85em;
    color: var(--muted-foreground);
    text-align: center;
}

.news-prose :deep(iframe) {
    width: 100%;
    max-width: 100%;
    aspect-ratio: 16 / 9;
    height: auto;
    border-radius: 0.75rem;
}

.news-prose :deep(table) {
    display: block;
    width: 100%;
    overflow-x: auto;
    border-collapse: collapse;
    font-size: 0.9em;
}

.news-prose :deep(th),
.news-prose :deep(td) {
    border: 1px solid var(--border);
    padding: 0.5em 0.75em;
}

.news-prose :deep(hr) {
    border-color: var(--border);
}
</style>
