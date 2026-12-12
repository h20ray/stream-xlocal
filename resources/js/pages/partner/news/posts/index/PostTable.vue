<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    destroy as destroyPost,
    edit as editPost,
    preview as previewPost,
    restore as restorePost,
    trash as trashPost,
} from '@/routes/partner/news/posts';
import type { NewsPostStatus } from '../../types';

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
}>();

const { t } = useI18n();

function ids(row: PostRow) {
    return { newsStation: props.stationId, newsPost: row.id };
}

function formatDate(value: string | null): string {
    return value
        ? new Date(value).toLocaleString(undefined, {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';
}

function title(row: PostRow): string {
    return row.title || t('news_admin.posts.untitled');
}

function moveToTrash(row: PostRow): void {
    router.delete(trashPost.url(ids(row)), { preserveScroll: true });
}

function restore(row: PostRow): void {
    router.post(restorePost.url(ids(row)), {}, { preserveScroll: true });
}

function deletePermanently(row: PostRow): void {
    if (
        window.confirm(
            t('news_admin.posts.confirm_delete', { title: title(row) }),
        )
    ) {
        router.delete(destroyPost.url(ids(row)), { preserveScroll: true });
    }
}
</script>

<template>
    <Card class="gap-0 overflow-hidden py-0">
        <Table class="text-base">
            <TableHeader class="bg-muted/50">
                <TableRow>
                    <TableHead class="h-12 px-4 text-sm font-semibold">
                        {{ $t('news_admin.posts.col_title') }}
                    </TableHead>
                    <TableHead
                        class="hidden h-12 px-4 text-sm font-semibold md:table-cell"
                    >
                        {{ $t('news_admin.posts.col_author') }}
                    </TableHead>
                    <TableHead
                        class="hidden h-12 px-4 text-sm font-semibold lg:table-cell"
                    >
                        {{ $t('news_admin.posts.col_categories') }}
                    </TableHead>
                    <TableHead
                        class="hidden h-12 px-4 text-sm font-semibold md:table-cell"
                    >
                        {{ $t('news_admin.posts.col_date') }}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-if="!rows.length">
                    <TableCell
                        colspan="4"
                        class="px-4 py-8 text-center text-muted-foreground"
                    >
                        {{ $t('news_admin.posts.empty') }}
                    </TableCell>
                </TableRow>
                <TableRow v-for="row in rows" :key="row.id" class="align-top">
                    <TableCell class="px-4 py-3 whitespace-normal">
                        <div class="font-semibold">
                            <Link
                                v-if="row.can.update"
                                :href="editPost.url(ids(row))"
                                class="text-primary hover:underline"
                                >{{ title(row) }}</Link
                            >
                            <span v-else>{{ title(row) }}</span>
                            <span
                                v-if="
                                    currentStatus === 'all' &&
                                    row.status !== 'published'
                                "
                                class="font-normal text-muted-foreground"
                            >
                                — {{ row.status_label }}</span
                            >
                            <Badge
                                v-if="row.is_featured"
                                variant="outline"
                                class="ml-2 border-transparent bg-amber-500/10 text-amber-600 dark:text-amber-400"
                                >{{
                                    $t('news_admin.posts.featured_badge')
                                }}</Badge
                            >
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground md:hidden">
                            {{ row.author ?? '—' }} ·
                            {{ formatDate(row.date) }}
                        </p>
                        <!-- Row actions: always visible (newsroom: nothing hidden) -->
                        <div class="mt-2 flex flex-wrap gap-2">
                            <Button
                                v-if="row.can.update"
                                variant="outline"
                                size="lg"
                                class="text-base"
                                as-child
                            >
                                <Link :href="editPost.url(ids(row))">{{
                                    $t('news_admin.posts.edit')
                                }}</Link>
                            </Button>
                            <Button
                                v-if="row.can.delete"
                                type="button"
                                variant="outline"
                                size="lg"
                                class="text-base text-destructive hover:text-destructive"
                                @click="moveToTrash(row)"
                            >
                                {{ $t('news_admin.posts.trash') }}
                            </Button>
                            <Button
                                v-if="row.can.restore"
                                type="button"
                                variant="outline"
                                size="lg"
                                class="text-base"
                                @click="restore(row)"
                            >
                                {{ $t('news_admin.posts.restore') }}
                            </Button>
                            <Button
                                v-if="row.can.force_delete"
                                type="button"
                                variant="outline"
                                size="lg"
                                class="text-base text-destructive hover:text-destructive"
                                @click="deletePermanently(row)"
                            >
                                {{ $t('news_admin.posts.delete_permanently') }}
                            </Button>
                            <Button
                                v-if="row.public_url"
                                variant="ghost"
                                size="lg"
                                class="text-base"
                                as-child
                            >
                                <a
                                    :href="row.public_url"
                                    target="_blank"
                                    rel="noopener"
                                    >{{ $t('news_admin.posts.view') }}</a
                                >
                            </Button>
                            <Button
                                v-else-if="row.status !== 'trash'"
                                variant="ghost"
                                size="lg"
                                class="text-base"
                                as-child
                            >
                                <a
                                    :href="previewPost.url(ids(row))"
                                    target="_blank"
                                    rel="noopener"
                                    >{{ $t('news_admin.posts.preview') }}</a
                                >
                            </Button>
                        </div>
                    </TableCell>
                    <TableCell class="hidden px-4 py-3 md:table-cell">
                        {{ row.author ?? '—' }}
                    </TableCell>
                    <TableCell
                        class="hidden px-4 py-3 whitespace-normal lg:table-cell"
                    >
                        {{ row.categories.join(', ') || '—' }}
                    </TableCell>
                    <TableCell class="hidden px-4 py-3 text-sm md:table-cell">
                        <span class="block text-muted-foreground">{{
                            $t(`news_admin.posts.date_${row.date_kind}`)
                        }}</span>
                        {{ formatDate(row.date) }}
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </Card>
</template>
