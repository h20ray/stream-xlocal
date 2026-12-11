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
                        class="mr-1 text-white/30"
                        aria-hidden="true"
                        >|</span
                    >
                    <Link
                        :href="href(status)"
                        class="rounded px-1.5 py-1 hover:text-blue-200"
                        :class="
                            current === status
                                ? 'font-bold text-white'
                                : 'text-blue-300 underline'
                        "
                        :aria-current="current === status ? 'page' : undefined"
                    >
                        {{ $t(`news_admin.status.${status}`) }}
                        <span class="text-white/60"
                            >({{ counts[status] ?? 0 }})</span
                        >
                    </Link>
                </li>
            </template>
        </ul>
    </nav>
</template>
