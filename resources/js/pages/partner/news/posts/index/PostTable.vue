<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText, ImageIcon, Star } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { edit as editPost } from '@/routes/partner/news/posts';
import { postStatusClass } from '../../postStatus';
import type { NewsPostStatus } from '../../types';
import PostRowActions from './PostRowActions.vue';

export interface PostRow {
    id: number;
    title: string;
    status: NewsPostStatus;
    status_label: string;
    author: string | null;
    categories: string[];
    date: string | null;
    date_kind: 'published' | 'scheduled' | 'modified';
    is_featured: boolean;
    view_count: number;
    featured_image_url: string | null;
    public_url: string | null;
    can: {
        update: boolean;
        delete: boolean;
        restore: boolean;
        force_delete: boolean;
    };
}

const props = defineProps<{
    stationId: number;
    rows: PostRow[];
    currentStatus: string;
    hasFilters: boolean;
}>();

const { t } = useI18n();
const { formatDateTime } = useDateFormatter();

function title(row: PostRow): string {
    return row.title || t('news_admin.posts.untitled');
}

function editHref(row: PostRow): string {
    return editPost.url({ newsStation: props.stationId, newsPost: row.id });
}
</script>

<template>
    <div
        v-if="!rows.length"
        class="flex flex-col items-center gap-2 px-6 py-16 text-center"
    >
        <div
            class="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground"
        >
            <FileText class="size-5" />
        </div>
        <p class="text-sm font-medium">{{ t('news_admin.posts.empty') }}</p>
        <p class="text-sm text-muted-foreground">
            {{
                hasFilters
                    ? t('news_admin.posts.empty_filtered')
                    : t('news_admin.posts.empty_hint')
            }}
        </p>
    </div>

    <Table v-else>
        <TableHeader>
            <TableRow>
                <TableHead class="px-4">
                    {{ t('news_admin.posts.col_title') }}
                </TableHead>
                <TableHead class="hidden px-4 md:table-cell">
                    {{ t('news_admin.posts.col_author') }}
                </TableHead>
                <TableHead class="hidden px-4 lg:table-cell">
                    {{ t('news_admin.posts.col_categories') }}
                </TableHead>
                <TableHead class="hidden px-4 text-right sm:table-cell">
                    {{ t('news_admin.posts.col_views') }}
                </TableHead>
                <TableHead class="hidden px-4 md:table-cell">
                    {{ t('news_admin.posts.col_date') }}
                </TableHead>
                <TableHead class="w-12 px-4">
                    <span class="sr-only">{{
                        t('news_admin.posts.col_actions')
                    }}</span>
                </TableHead>
            </TableRow>
        </TableHeader>
        <TableBody>
            <TableRow v-for="row in rows" :key="row.id">
                <TableCell class="px-4 py-3 whitespace-normal">
                    <div class="flex items-center gap-3">
                        <div
                            class="hidden size-10 shrink-0 items-center justify-center overflow-hidden rounded-md bg-muted text-muted-foreground sm:flex"
                        >
                            <img
                                v-if="row.featured_image_url"
                                :src="row.featured_image_url"
                                alt=""
                                class="size-full object-cover"
                                loading="lazy"
                            />
                            <ImageIcon v-else class="size-4" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    v-if="row.can.update"
                                    :href="editHref(row)"
                                    class="font-medium hover:underline"
                                    >{{ title(row) }}</Link
                                >
                                <span v-else class="font-medium">{{
                                    title(row)
                                }}</span>
                                <Star
                                    v-if="row.is_featured"
                                    class="size-3.5 fill-amber-400 text-amber-400"
                                    :aria-label="
                                        t('news_admin.posts.featured_badge')
                                    "
                                />
                                <Badge
                                    v-if="currentStatus === 'all'"
                                    variant="outline"
                                    :class="postStatusClass(row.status)"
                                >
                                    {{ row.status_label }}
                                </Badge>
                            </div>
                            <p
                                class="mt-0.5 text-xs text-muted-foreground md:hidden"
                            >
                                {{ row.author ?? '—' }} ·
                                {{ formatDateTime(row.date) }}
                            </p>
                        </div>
                    </div>
                </TableCell>
                <TableCell
                    class="hidden px-4 py-3 text-muted-foreground md:table-cell"
                >
                    {{ row.author ?? '—' }}
                </TableCell>
                <TableCell
                    class="hidden px-4 py-3 whitespace-normal text-muted-foreground lg:table-cell"
                >
                    {{ row.categories.join(', ') || '—' }}
                </TableCell>
                <TableCell
                    class="hidden px-4 py-3 text-right text-muted-foreground tabular-nums sm:table-cell"
                >
                    {{ row.view_count.toLocaleString() }}
                </TableCell>
                <TableCell class="hidden px-4 py-3 md:table-cell">
                    <span class="block text-xs text-muted-foreground">{{
                        t(`news_admin.posts.date_${row.date_kind}`)
                    }}</span>
                    {{ row.date ? formatDateTime(row.date) : '—' }}
                </TableCell>
                <TableCell class="px-4 py-3 text-right">
                    <PostRowActions
                        :station-id="stationId"
                        :row="row"
                        :title="title(row)"
                    />
                </TableCell>
            </TableRow>
        </TableBody>
    </Table>
</template>
