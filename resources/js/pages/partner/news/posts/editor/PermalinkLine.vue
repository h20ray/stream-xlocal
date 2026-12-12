<script setup lang="ts">
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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
        <span class="font-semibold text-foreground">{{
            $t('news_admin.editor.permalink')
        }}</span>
        <template v-if="!isEditing">
            <span class="break-all text-muted-foreground"
                >{{ baseUrl }}/<strong class="text-foreground">{{
                    (edited ? slug : currentSlug) || '…'
                }}</strong></span
            >
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="text-sm"
                @click="startEditing"
            >
                {{ $t('news_admin.editor.edit_slug') }}
            </Button>
        </template>
        <template v-else>
            <span class="text-muted-foreground">{{ baseUrl }}/</span>
            <Label for="news-slug" class="sr-only">{{
                $t('news_admin.editor.slug')
            }}</Label>
            <Input
                id="news-slug"
                v-model="draft"
                type="text"
                maxlength="200"
                class="h-9 w-auto min-w-0 flex-1 md:text-base"
                @keydown.enter.prevent="confirm"
            />
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="text-sm font-semibold"
                @click="confirm"
            >
                {{ $t('news_admin.common.ok') }}
            </Button>
            <Button
                type="button"
                variant="link"
                class="h-auto p-0 text-sm underline"
                @click="isEditing = false"
            >
                {{ $t('news_admin.common.cancel') }}
            </Button>
        </template>
    </div>
</template>
