<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Eye } from '@lucide/vue';
import type { Component } from 'vue';
import {
    Card,
    CardAction,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { edit as editPost } from '@/routes/partner/news/posts';
import type { DashboardPost } from '../types';

/**
 * One dashboard list ("Your drafts", "Scheduled", ...): up to five posts with
 * a link to the full, pre-filtered post list.
 */
const props = defineProps<{
    title: string;
    icon: Component;
    posts: DashboardPost[];
    stationId: number;
    viewAllHref?: string;
    showViews?: boolean;
    emptyText: string;
}>();

const { formatDateTime } = useDateFormatter();

function href(post: DashboardPost): string | null {
    if (post.can_edit) {
        return editPost.url({
            newsStation: props.stationId,
            newsPost: post.id,
        });
    }

    return post.public_url;
}
</script>

<template>
    <Card class="gap-0 py-0">
        <CardHeader class="border-b px-5 py-4 [.border-b]:pb-4">
            <CardTitle class="flex items-center gap-2 text-sm font-semibold">
                <component :is="icon" class="size-4 text-muted-foreground" />
                {{ title }}
            </CardTitle>
            <CardAction v-if="viewAllHref">
                <Link
                    :href="viewAllHref"
                    class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                >
                    {{ $t('news_admin.dashboard.view_all') }}
                    <ArrowRight class="size-3" />
                </Link>
            </CardAction>
        </CardHeader>
        <CardContent class="px-0">
            <p
                v-if="!posts.length"
                class="px-5 py-8 text-center text-sm text-muted-foreground"
            >
                {{ emptyText }}
            </p>
            <ul v-else class="divide-y">
                <li v-for="post in posts" :key="post.id">
                    <component
                        :is="href(post) ? Link : 'div'"
                        :href="href(post) ?? undefined"
                        class="flex items-center gap-3 px-5 py-3 transition-colors"
                        :class="href(post) ? 'hover:bg-muted/50' : ''"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">
                                {{
                                    post.title ||
                                    $t('news_admin.posts.untitled')
                                }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                <template v-if="post.author">
                                    {{ post.author }} ·
                                </template>
                                {{ formatDateTime(post.date) }}
                            </p>
                        </div>
                        <span
                            v-if="showViews"
                            class="flex shrink-0 items-center gap-1 text-xs text-muted-foreground tabular-nums"
                        >
                            <Eye class="size-3.5" />
                            {{ post.view_count.toLocaleString() }}
                        </span>
                    </component>
                </li>
            </ul>
        </CardContent>
    </Card>
</template>
