<script setup lang="ts">
import { ref } from 'vue';

/**
 * "Permalink: https://xlocal.id/usmjaya/berita/judul-berita [Sunting]"
 * under the title, like WordPress.
 */
const props = defineProps<{
    baseUrl: string;
    currentSlug: string;
}>();

const slug = defineModel<string>({ required: true });
const edited = defineModel<boolean>('edited', { required: true });

const isEditing = ref(false);
const draft = ref('');

function startEditing(): void {
    draft.value = (edited.value ? slug.value : props.currentSlug) || '';
    isEditing.value = true;
}

function confirm(): void {
    const cleaned = draft.value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    slug.value = cleaned;
    edited.value = cleaned !== '';
    isEditing.value = false;
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[15px]">
        <span class="font-semibold text-white/80">{{
            $t('news_admin.editor.permalink')
        }}</span>
        <template v-if="!isEditing">
            <span class="break-all text-white/70"
                >{{ baseUrl }}/<strong class="text-white">{{
                    (edited ? slug : currentSlug) || '…'
                }}</strong></span
            >
            <button
                type="button"
                class="min-h-8 rounded border border-white/30 px-2 text-sm hover:bg-white/10"
                @click="startEditing"
            >
                {{ $t('news_admin.editor.edit_slug') }}
            </button>
        </template>
        <template v-else>
            <span class="text-white/70">{{ baseUrl }}/</span>
            <label for="news-slug" class="sr-only">{{
                $t('news_admin.editor.slug')
            }}</label>
            <input
                id="news-slug"
                v-model="draft"
                type="text"
                maxlength="200"
                class="h-9 min-w-0 flex-1 rounded border border-white/30 bg-white px-2 text-base text-gray-900"
                @keydown.enter.prevent="confirm"
            />
            <button
                type="button"
                class="min-h-8 rounded border border-white/30 px-3 text-sm font-semibold hover:bg-white/10"
                @click="confirm"
            >
                {{ $t('news_admin.common.ok') }}
            </button>
            <button
                type="button"
                class="text-sm text-blue-300 underline"
                @click="isEditing = false"
            >
                {{ $t('news_admin.common.cancel') }}
            </button>
        </template>
    </div>
</template>
