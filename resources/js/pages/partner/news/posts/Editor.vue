<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ImagePlus, Info } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import MediaLibraryDialog from '@/components/news-editor/media/MediaLibraryDialog.vue';
import type { MediaItem } from '@/components/news-editor/media/useMediaLibrary';
import NewsRichEditor from '@/components/news-editor/NewsRichEditor.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    index as postsIndex,
    preview as previewPost,
    store as storePost,
    trash as trashPost,
    update as updatePost,
} from '@/routes/partner/news/posts';
import { postStatusClass } from '../postStatus';
import type {
    EditorCan,
    EditorFormData,
    EditorPost,
    NewsCategoryNode,
    NewsPostStatus,
    NewsStation,
    NewsViewer,
    SaveIntent,
} from '../types';
import CategoryBox from './editor/CategoryBox.vue';
import ExcerptBox from './editor/ExcerptBox.vue';
import FeaturedFlagBox from './editor/FeaturedFlagBox.vue';
import FeaturedImageBox from './editor/FeaturedImageBox.vue';
import PermalinkLine from './editor/PermalinkLine.vue';
import PublishBox from './editor/PublishBox.vue';
import TagBox from './editor/TagBox.vue';
import { usePostAutosave } from './editor/usePostAutosave';
import { useUnsavedChangesGuard } from './editor/useUnsavedChangesGuard';

const props = defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    post: EditorPost | null;
    can: EditorCan;
    categories: NewsCategoryNode[];
    publicBaseUrl: string;
    timezone: string;
    backUrl?: string;
}>();

const MAX_UPLOAD_MB = 12;

const { t } = useI18n();

const postId = ref<number | null>(props.post?.id ?? null);
const status = ref<NewsPostStatus | null>(props.post?.status ?? null);
const currentSlug = ref(props.post?.slug ?? '');
const slugEdited = ref(false);

const form = useForm<EditorFormData>({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    body: props.post?.body ?? '',
    excerpt: props.post?.excerpt ?? '',
    featured_image_url: props.post?.featured_image_url ?? '',
    is_featured: props.post?.is_featured ?? false,
    category_ids: props.post?.category_ids ?? [],
    tags: props.post?.tags ?? [],
    published_at: props.post?.published_at ?? '',
});

const isLive = computed(
    () => status.value === 'published' || status.value === 'scheduled',
);
const isReadOnly = computed(() => !props.can.update);

function payload(): EditorFormData {
    return {
        ...form.data(),
        slug: slugEdited.value ? form.slug : '',
    };
}

const autosave = usePostAutosave({
    stationId: props.station.id,
    postId,
    enabled: () => !isLive.value && !isReadOnly.value,
    isDirty: () => form.isDirty,
    isBusy: () => form.processing,
    payload,
    onSaved: (saved, response) => {
        form.defaults({
            ...saved,
            slug: slugEdited.value ? saved.slug : form.slug,
        });
        currentSlug.value = response.slug;
    },
});

const isDirty = computed(() => form.isDirty);
useUnsavedChangesGuard(isDirty, () => t('news_admin.editor.leave_confirm'));

const autosaveMessage = computed(() => {
    if (isLive.value) {
        return form.isDirty ? t('news_admin.editor.unsaved_live') : '';
    }

    switch (autosave.state.value) {
        case 'saving':
            return t('news_admin.editor.autosave_saving');
        case 'failed':
            return t('news_admin.editor.autosave_failed');
        case 'saved':
            return t('news_admin.editor.autosave_saved', {
                time: autosave.savedAt.value?.toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit',
                }),
            });
        default:
            return form.isDirty ? t('news_admin.editor.unsaved_changes') : '';
    }
});

function save(intent: SaveIntent): void {
    const options = {
        preserveScroll: true,
        preserveState: 'errors' as const,
    };

    form.transform(() => ({ ...payload(), intent }));

    if (postId.value) {
        form.put(
            updatePost.url({
                newsStation: props.station.id,
                newsPost: postId.value,
            }),
            options,
        );

        return;
    }

    form.post(storePost.url(props.station.id), options);
}

async function openPreview(): Promise<void> {
    const previewWindow = window.open('', '_blank');

    if (!isLive.value && !isReadOnly.value) {
        await autosave.saveNow();
    }

    if (!postId.value) {
        previewWindow?.close();
        window.alert(t('news_admin.editor.preview_needs_content'));

        return;
    }

    const url = previewPost.url({
        newsStation: props.station.id,
        newsPost: postId.value,
    });

    if (previewWindow) {
        previewWindow.location.href = url;
    } else {
        window.location.href = url;
    }
}

function moveToTrash(): void {
    if (!postId.value) {
        return;
    }

    form.defaults();
    router.delete(
        trashPost.url({
            newsStation: props.station.id,
            newsPost: postId.value,
        }),
    );
}

const editorRef = ref<InstanceType<typeof NewsRichEditor> | null>(null);
const mediaOpen = ref(false);
const mediaMode = ref<'insert' | 'featured'>('insert');

function openMedia(mode: 'insert' | 'featured'): void {
    mediaMode.value = mode;
    mediaOpen.value = true;
}

function onMediaChosen(item: MediaItem): void {
    if (mediaMode.value === 'featured') {
        form.featured_image_url = item.url;

        return;
    }

    editorRef.value?.insertImage(item.url, item.alt);
}

const pageTitle = computed(() =>
    props.post
        ? t('news_admin.editor.edit_title')
        : t('news_admin.editor.add_title'),
);
</script>

<template>
    <Head :title="pageTitle" />

    <div class="space-y-6">
        <div class="flex flex-wrap items-center gap-3">
            <Button
                variant="ghost"
                size="icon"
                class="-ml-2"
                as-child
                :aria-label="$t('news_admin.editor.back_to_list')"
            >
                <Link :href="backUrl || postsIndex.url(station.id)">
                    <ArrowLeft />
                </Link>
            </Button>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ pageTitle }}
            </h1>
            <Badge
                v-if="post"
                variant="outline"
                :class="postStatusClass(post.status)"
            >
                {{ post.status_label }}
            </Badge>
        </div>

        <Alert v-if="isReadOnly">
            <Info />
            <AlertDescription>
                {{ $t('news_admin.editor.read_only') }}
            </AlertDescription>
        </Alert>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <!-- Main column: title, permalink, media button, editor -->
            <div class="min-w-0 space-y-3">
                <Label for="news-title" class="sr-only">{{
                    $t('news_admin.fields.title')
                }}</Label>
                <Input
                    id="news-title"
                    v-model="form.title"
                    type="text"
                    maxlength="255"
                    class="h-auto border-0 bg-transparent px-0 py-2 text-3xl font-semibold shadow-none focus-visible:ring-0 md:text-3xl dark:bg-transparent"
                    :placeholder="$t('news_admin.editor.title_placeholder')"
                    :readonly="isReadOnly"
                    @blur="autosave.saveNow"
                />
                <p v-if="form.errors.title" class="text-sm text-destructive">
                    {{ form.errors.title }}
                </p>

                <PermalinkLine
                    v-if="postId || form.title"
                    v-model="form.slug"
                    v-model:edited="slugEdited"
                    :base-url="publicBaseUrl"
                    :current-slug="currentSlug"
                />

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="isReadOnly"
                        @click="openMedia('insert')"
                    >
                        <ImagePlus />
                        {{ $t('news_admin.editor.add_media') }}
                    </Button>
                    <span
                        class="text-sm text-muted-foreground"
                        aria-live="polite"
                        >{{ autosaveMessage }}</span
                    >
                </div>

                <NewsRichEditor
                    ref="editorRef"
                    v-model="form.body"
                    :editable="!isReadOnly"
                    :placeholder="$t('news_admin.editor.body_placeholder')"
                    @blur="autosave.saveNow"
                />
                <p v-if="form.errors.body" class="text-sm text-destructive">
                    {{ form.errors.body }}
                </p>
            </div>

            <!-- Sidebar boxes in WordPress order; drops below on small screens -->
            <aside class="space-y-4">
                <PublishBox
                    v-model:published-at="form.published_at"
                    :status="status"
                    :status-label="post?.status_label ?? null"
                    :can="can"
                    :processing="form.processing"
                    :exists="postId !== null"
                    @save="save"
                    @preview="openPreview"
                    @trash="moveToTrash"
                />
                <p
                    v-if="form.errors.published_at"
                    class="text-sm text-destructive"
                >
                    {{ form.errors.published_at }}
                </p>
                <CategoryBox
                    v-model="form.category_ids"
                    :station-id="station.id"
                    :categories="categories"
                    :can-add="can.manage_categories"
                />
                <TagBox v-model="form.tags" :station-id="station.id" />
                <FeaturedImageBox
                    :image-url="form.featured_image_url"
                    @choose="openMedia('featured')"
                    @remove="form.featured_image_url = ''"
                />
                <FeaturedFlagBox
                    v-if="can.feature"
                    v-model="form.is_featured"
                />
                <ExcerptBox v-model="form.excerpt" />
            </aside>
        </div>

        <MediaLibraryDialog
            v-model:open="mediaOpen"
            :station-id="station.id"
            :mode="mediaMode"
            :max-upload-mb="MAX_UPLOAD_MB"
            @choose="onMediaChosen"
        />
    </div>
</template>
