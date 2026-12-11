<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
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
    <div class="overflow-hidden rounded-md border border-white/15">
        <table class="w-full text-left text-base">
            <thead class="bg-white/5 text-sm text-white/70">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">
                        {{ $t('news_admin.posts.col_title') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 font-semibold md:table-cell"
                    >
                        {{ $t('news_admin.posts.col_author') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 font-semibold lg:table-cell"
                    >
                        {{ $t('news_admin.posts.col_categories') }}
                    </th>
                    <th
                        scope="col"
                        class="hidden px-4 py-3 font-semibold md:table-cell"
                    >
                        {{ $t('news_admin.posts.col_date') }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <tr v-if="!rows.length">
                    <td colspan="4" class="px-4 py-8 text-center text-white/60">
                        {{ $t('news_admin.posts.empty') }}
                    </td>
                </tr>
                <tr
                    v-for="row in rows"
                    :key="row.id"
                    class="group align-top hover:bg-white/5"
                >
                    <td class="px-4 py-3">
                        <div class="font-semibold">
                            <Link
                                v-if="row.can.update"
                                :href="editPost.url(ids(row))"
                                class="text-blue-300 hover:text-blue-200 hover:underline"
                                >{{ title(row) }}</Link
                            >
                            <span v-else class="text-white">{{
                                title(row)
                            }}</span>
                            <span
                                v-if="
                                    currentStatus === 'all' &&
                                    row.status !== 'published'
                                "
                                class="font-normal text-white/60"
                            >
                                — {{ row.status_label }}</span
                            >
                            <span
                                v-if="row.is_featured"
                                class="ml-2 rounded bg-amber-400/20 px-1.5 py-0.5 text-xs font-semibold text-amber-200"
                                >{{
                                    $t('news_admin.posts.featured_badge')
                                }}</span
                            >
                        </div>
                        <p class="mt-1 text-sm text-white/60 md:hidden">
                            {{ row.author ?? '—' }} ·
                            {{ formatDate(row.date) }}
                        </p>
                        <!-- Row actions: on hover/focus like WordPress; always shown on touch screens -->
                        <div
                            class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm md:opacity-0 md:group-focus-within:opacity-100 md:group-hover:opacity-100"
                        >
                            <Link
                                v-if="row.can.update"
                                :href="editPost.url(ids(row))"
                                class="text-blue-300 underline"
                                >{{ $t('news_admin.posts.edit') }}</Link
                            >
                            <button
                                v-if="row.can.delete"
                                type="button"
                                class="text-red-300 underline"
                                @click="moveToTrash(row)"
                            >
                                {{ $t('news_admin.posts.trash') }}
                            </button>
                            <button
                                v-if="row.can.restore"
                                type="button"
                                class="text-blue-300 underline"
                                @click="restore(row)"
                            >
                                {{ $t('news_admin.posts.restore') }}
                            </button>
                            <button
                                v-if="row.can.force_delete"
                                type="button"
                                class="text-red-300 underline"
                                @click="deletePermanently(row)"
                            >
                                {{ $t('news_admin.posts.delete_permanently') }}
                            </button>
                            <a
                                v-if="row.public_url"
                                :href="row.public_url"
                                target="_blank"
                                rel="noopener"
                                class="text-blue-300 underline"
                                >{{ $t('news_admin.posts.view') }}</a
                            >
                            <a
                                v-else-if="row.status !== 'trash'"
                                :href="previewPost.url(ids(row))"
                                target="_blank"
                                rel="noopener"
                                class="text-blue-300 underline"
                                >{{ $t('news_admin.posts.preview') }}</a
                            >
                        </div>
                    </td>
                    <td class="hidden px-4 py-3 md:table-cell">
                        {{ row.author ?? '—' }}
                    </td>
                    <td class="hidden px-4 py-3 lg:table-cell">
                        {{ row.categories.join(', ') || '—' }}
                    </td>
                    <td class="hidden px-4 py-3 text-sm md:table-cell">
                        <span class="block text-white/60">{{
                            $t(`news_admin.posts.date_${row.date_kind}`)
                        }}</span>
                        {{ formatDate(row.date) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
