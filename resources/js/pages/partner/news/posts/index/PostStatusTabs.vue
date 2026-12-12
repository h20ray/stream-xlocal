<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { index as postsIndex } from '@/routes/partner/news/posts';

/**
 * WordPress "subsubsub" status links: Semua (n) | Terbit (n) | ...
 * Empty statuses are hidden, except "Semua".
 */
const props = defineProps<{
    stationId: number;
    current: string;
    counts: Record<string, number>;
}>();

const tabs = ['all', 'published', 'scheduled', 'draft', 'pending', 'trash'];

function href(status: string): string {
    return postsIndex.url(props.stationId, {
        query: status === 'all' ? {} : { status },
    });
}
</script>

<template>
    <nav :aria-label="$t('news_admin.posts.status_filter')">
        <ul class="flex flex-wrap items-center gap-x-1 gap-y-2 text-base">
            <template v-for="(status, index) in tabs" :key="status">
                <li
                    v-if="status === 'all' || (counts[status] ?? 0) > 0"
                    class="flex items-center"
                >
                    <span
                        v-if="index > 0"
                        class="mr-1 text-muted-foreground/50"
                        aria-hidden="true"
                        >|</span
                    >
                    <Link
                        :href="href(status)"
                        class="rounded-md px-2 py-1 hover:bg-muted/50"
                        :class="
                            current === status
                                ? 'bg-accent font-bold text-accent-foreground'
                                : 'text-primary underline underline-offset-4'
                        "
                        :aria-current="current === status ? 'page' : undefined"
                    >
                        {{ $t(`news_admin.status.${status}`) }}
                        <span class="text-muted-foreground"
                            >({{ counts[status] ?? 0 }})</span
                        >
                    </Link>
                </li>
            </template>
        </ul>
    </nav>
</template>
