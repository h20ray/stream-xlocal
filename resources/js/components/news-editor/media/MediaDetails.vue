<script setup lang="ts">
import { ref, watch } from 'vue';
import type { MediaItem } from './useMediaLibrary';

const props = defineProps<{
    item: MediaItem;
    saveAlt: (item: MediaItem, alt: string) => Promise<MediaItem>;
    remove: (item: MediaItem) => Promise<void>;
}>();

const emit = defineEmits<{
    removed: [];
    altSaved: [item: MediaItem];
}>();

const alt = ref(props.item.alt ?? '');
const isSaving = ref(false);
const savedMessage = ref(false);

watch(
    () => props.item.id,
    () => {
        alt.value = props.item.alt ?? '';
        savedMessage.value = false;
    },
);

async function submitAlt(): Promise<void> {
    isSaving.value = true;

    try {
        const updated = await props.saveAlt(props.item, alt.value);
        savedMessage.value = true;
        emit('altSaved', updated);
    } finally {
        isSaving.value = false;
    }
}

async function removeItem(message: string): Promise<void> {
    if (!window.confirm(message)) {
        return;
    }

    await props.remove(props.item);
    emit('removed');
}
</script>

<template>
    <div class="space-y-3 text-gray-900">
        <h3 class="text-base font-semibold">
            {{ $t('news_admin.media.details') }}
        </h3>
        <img
            :src="item.url"
            :alt="item.alt ?? ''"
            class="max-h-48 w-full rounded border border-gray-200 bg-gray-100 object-contain"
        />
        <p class="text-sm break-all text-gray-600">
            {{ item.name }}
            <span v-if="item.width && item.height">
                · {{ item.width }} × {{ item.height }}
            </span>
        </p>
        <form class="space-y-2" @submit.prevent="submitAlt">
            <label for="news-media-alt" class="block text-sm font-semibold">
                {{ $t('news_admin.media.alt') }}
            </label>
            <input
                id="news-media-alt"
                v-model="alt"
                type="text"
                maxlength="255"
                class="h-11 w-full rounded border border-gray-400 px-3 text-base"
                @input="savedMessage = false"
            />
            <p class="text-xs text-gray-600">
                {{ $t('news_admin.media.alt_hint') }}
            </p>
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="min-h-10 rounded border border-gray-400 bg-white px-3 text-sm font-semibold hover:bg-gray-100 disabled:opacity-50"
                    :disabled="isSaving"
                >
                    {{ $t('news_admin.media.save_alt') }}
                </button>
                <span
                    v-if="savedMessage"
                    class="text-sm text-green-700"
                    aria-live="polite"
                >
                    {{ $t('news_admin.media.alt_saved') }}
                </span>
            </div>
        </form>
        <button
            type="button"
            class="text-sm text-red-700 underline hover:text-red-900"
            @click="removeItem($t('news_admin.media.confirm_delete'))"
        >
            {{ $t('news_admin.media.delete') }}
        </button>
    </div>
</template>
