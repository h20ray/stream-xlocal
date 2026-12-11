<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import type { NewsPaginated } from '../types';

defineProps<{
    posts: NewsPaginated;
}>();
</script>

<template>
    <nav
        v-if="posts.last_page > 1"
        class="mt-8 flex items-center justify-between gap-3"
        :aria-label="$t('news_public.pagination')"
    >
        <Link
            v-if="posts.prev_page_url"
            :href="posts.prev_page_url"
            rel="prev"
            class="inline-flex h-10 items-center gap-1 rounded-full border border-border px-4 text-sm font-medium hover:bg-accent"
        >
            <ChevronLeft class="size-4" />
            {{ $t('news_public.newer') }}
        </Link>
        <span v-else />

        <span class="text-sm text-muted-foreground">
            {{
                $t('news_public.page_of', {
                    page: posts.current_page,
                    total: posts.last_page,
                })
            }}
        </span>

        <Link
            v-if="posts.next_page_url"
            :href="posts.next_page_url"
            rel="next"
            class="inline-flex h-10 items-center gap-1 rounded-full border border-border px-4 text-sm font-medium hover:bg-accent"
        >
            {{ $t('news_public.older') }}
            <ChevronRight class="size-4" />
        </Link>
        <span v-else />
    </nav>
</template>
