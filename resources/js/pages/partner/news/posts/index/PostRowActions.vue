<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    ExternalLink,
    Eye,
    MoreHorizontal,
    PencilLine,
    RotateCcw,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    destroy as destroyPost,
    edit as editPost,
    preview as previewPost,
    restore as restorePost,
    trash as trashPost,
} from '@/routes/partner/news/posts';
import type { PostRow } from './PostTable.vue';

/**
 * Per-row ⋯ menu for the post list. Moving to the trash is reversible, so it
 * runs straight away; permanent delete asks for confirmation first.
 */
const props = defineProps<{
    stationId: number;
    row: PostRow;
    title: string;
}>();

const { t } = useI18n();
const confirmingDelete = ref(false);

function ids() {
    return { newsStation: props.stationId, newsPost: props.row.id };
}

function moveToTrash(): void {
    router.delete(trashPost.url(ids()), { preserveScroll: true });
}

function restore(): void {
    router.post(restorePost.url(ids()), {}, { preserveScroll: true });
}

function deletePermanently(): void {
    router.delete(destroyPost.url(ids()), { preserveScroll: true });
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="size-8"
                :aria-label="t('news_admin.posts.actions', { title })"
            >
                <MoreHorizontal />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-48">
            <DropdownMenuItem v-if="row.can.update" as-child>
                <Link :href="editPost.url(ids())">
                    <PencilLine />
                    {{ t('news_admin.posts.edit') }}
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem v-if="row.public_url" as-child>
                <a :href="row.public_url" target="_blank" rel="noopener">
                    <ExternalLink />
                    {{ t('news_admin.posts.view') }}
                </a>
            </DropdownMenuItem>
            <DropdownMenuItem v-else-if="row.status !== 'trash'" as-child>
                <a
                    :href="previewPost.url(ids())"
                    target="_blank"
                    rel="noopener"
                >
                    <Eye />
                    {{ t('news_admin.posts.preview') }}
                </a>
            </DropdownMenuItem>
            <DropdownMenuItem v-if="row.can.restore" @select="restore">
                <RotateCcw />
                {{ t('news_admin.posts.restore') }}
            </DropdownMenuItem>
            <template v-if="row.can.delete || row.can.force_delete">
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    v-if="row.can.delete"
                    variant="destructive"
                    @select="moveToTrash"
                >
                    <Trash2 />
                    {{ t('news_admin.posts.trash') }}
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="row.can.force_delete"
                    variant="destructive"
                    @select="confirmingDelete = true"
                >
                    <Trash2 />
                    {{ t('news_admin.posts.delete_permanently') }}
                </DropdownMenuItem>
            </template>
        </DropdownMenuContent>
    </DropdownMenu>

    <ConfirmDialog
        v-model:open="confirmingDelete"
        :title="t('news_admin.posts.delete_permanently')"
        :description="t('news_admin.posts.confirm_delete', { title })"
        :confirm-label="t('news_admin.posts.delete_permanently')"
        @confirm="deletePermanently"
    />
</template>
