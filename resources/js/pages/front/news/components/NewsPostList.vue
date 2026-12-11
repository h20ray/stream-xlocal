<script setup lang="ts">
import type { NewsPostCardData } from '../types';
import NewsPostCard from './NewsPostCard.vue';

defineProps<{
    posts: NewsPostCardData[];
    emptyText: string;
}>();
</script>

<template>
    <div
        v-if="posts.length"
        class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
    >
        <NewsPostCard v-for="post in posts" :key="post.id" :post="post" />
    </div>
    <p
        v-else
        class="rounded-2xl border border-dashed border-border p-10 text-center text-sm text-muted-foreground"
    >
        {{ emptyText }}
    </p>
</template>
