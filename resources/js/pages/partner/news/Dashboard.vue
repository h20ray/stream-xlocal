<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CheckCircle2,
    Eye,
    ExternalLink,
    Flame,
    FilePen,
    Hourglass,
    Plus,
    Send,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import posts from '@/routes/partner/news/posts';
import PostListCard from './dashboard/PostListCard.vue';
import type {
    DashboardPost,
    NewsPostStatus,
    NewsStation,
    NewsStatusCounts,
    NewsViewer,
} from './types';

const props = defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    counts: NewsStatusCounts;
    public_url: string | null;
    my_drafts: DashboardPost[];
    pending_review: DashboardPost[] | null;
    scheduled: DashboardPost[];
    recent_published: DashboardPost[];
    most_read: DashboardPost[];
    total_views: number;
}>();

const { t } = useI18n();

function listUrl(status: NewsPostStatus): string {
    return posts.index.url(props.station.id, { query: { status } });
}

const stats = computed(() => [
    {
        status: 'published' as const,
        icon: CheckCircle2,
        tone: 'text-emerald-600 dark:text-emerald-400',
    },
    {
        status: 'draft' as const,
        icon: FilePen,
        tone: 'text-muted-foreground',
    },
    {
        status: 'pending' as const,
        icon: Hourglass,
        tone: 'text-amber-600 dark:text-amber-400',
    },
    {
        status: 'scheduled' as const,
        icon: CalendarClock,
        tone: 'text-sky-600 dark:text-sky-400',
    },
]);
</script>

<template>
    <Head :title="t('news_admin.dashboard.title')" />

    <div class="space-y-6">
        <AdminPageHeader
            :title="t('news_admin.dashboard.title')"
            :description="
                t('news_admin.dashboard.subtitle', { station: station.name })
            "
        >
            <template #actions>
                <Button v-if="public_url" variant="outline" as-child>
                    <a :href="public_url" target="_blank" rel="noopener">
                        <ExternalLink />
                        {{ t('news_admin.dashboard.view_site') }}
                    </a>
                </Button>
                <Button as-child>
                    <Link :href="posts.create.url(station.id)">
                        <Plus />
                        {{ t('news_admin.posts.add_new') }}
                    </Link>
                </Button>
            </template>
        </AdminPageHeader>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <Link
                v-for="stat in stats"
                :key="stat.status"
                :href="listUrl(stat.status)"
                class="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <Card
                    class="gap-3 px-5 py-4 transition-colors group-hover:border-foreground/20 group-hover:bg-muted/40"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ t(`news_admin.status.${stat.status}`) }}
                        </span>
                        <component
                            :is="stat.icon"
                            class="size-4"
                            :class="stat.tone"
                        />
                    </div>
                    <span class="text-2xl font-semibold tabular-nums">
                        {{ counts[stat.status] }}
                    </span>
                </Card>
            </Link>
            <Card class="col-span-2 gap-3 px-5 py-4 lg:col-span-1">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted-foreground">
                        {{ t('news_admin.dashboard.total_views') }}
                    </span>
                    <Eye class="size-4 text-violet-600 dark:text-violet-400" />
                </div>
                <span class="text-2xl font-semibold tabular-nums">
                    {{ total_views.toLocaleString() }}
                </span>
            </Card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="space-y-6">
                <PostListCard
                    :title="t('news_admin.dashboard.my_drafts')"
                    :icon="FilePen"
                    :posts="my_drafts"
                    :station-id="station.id"
                    :empty-text="t('news_admin.dashboard.no_drafts')"
                />
                <PostListCard
                    v-if="pending_review"
                    :title="t('news_admin.dashboard.pending_review')"
                    :icon="Send"
                    :posts="pending_review"
                    :station-id="station.id"
                    :view-all-href="listUrl('pending')"
                    :empty-text="t('news_admin.dashboard.no_pending')"
                />
            </div>
            <div class="space-y-6">
                <PostListCard
                    :title="t('news_admin.dashboard.scheduled')"
                    :icon="CalendarClock"
                    :posts="scheduled"
                    :station-id="station.id"
                    :view-all-href="listUrl('scheduled')"
                    :empty-text="t('news_admin.dashboard.no_scheduled')"
                />
                <PostListCard
                    :title="t('news_admin.dashboard.most_read')"
                    :icon="Flame"
                    :posts="most_read"
                    :station-id="station.id"
                    :empty-text="t('news_admin.dashboard.no_views')"
                    show-views
                />
                <PostListCard
                    :title="t('news_admin.dashboard.recent_published')"
                    :icon="CheckCircle2"
                    :posts="recent_published"
                    :station-id="station.id"
                    :view-all-href="listUrl('published')"
                    :empty-text="t('news_admin.dashboard.no_published')"
                />
            </div>
        </div>
    </div>
</template>
