<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { index as postsIndex } from '@/routes/partner/news/posts';
import type { NewsStatusCounts } from '../../types';

/**
 * Underline status tabs (same look as AdminTabNav) with a count per status.
 * Real links, so each tab is shareable and opens in a new tab. Empty
 * statuses are hidden, except "All" and the current one.
 */
const props = defineProps<{
    stationId: number;
    current: string;
    counts: NewsStatusCounts;
}>();

const tabs = [
    'all',
    'published',
    'scheduled',
    'draft',
    'pending',
    'trash',
] as const;

function href(status: string): string {
    return postsIndex.url(props.stationId, {
        query: status === 'all' ? {} : { status },
    });
}
</script>

<template>
    <nav
        :aria-label="$t('news_admin.posts.status_filter')"
        class="flex overflow-x-auto"
    >
        <template v-for="status in tabs" :key="status">
            <Link
                v-if="
                    status === 'all' ||
                    status === current ||
                    (counts[status] ?? 0) > 0
                "
                :href="href(status)"
                preserve-scroll
                class="flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium transition-colors"
                :class="
                    current === status
                        ? 'border-primary text-foreground'
                        : 'border-transparent text-muted-foreground hover:text-foreground'
                "
                :aria-current="current === status ? 'page' : undefined"
            >
                {{ $t(`news_admin.status.${status}`) }}
                <span
                    class="rounded-full px-1.5 py-0.5 text-xs leading-none tabular-nums"
                    :class="
                        current === status
                            ? 'bg-primary/10 text-primary'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    {{ counts[status] ?? 0 }}
                </span>
            </Link>
        </template>
    </nav>
</template>
