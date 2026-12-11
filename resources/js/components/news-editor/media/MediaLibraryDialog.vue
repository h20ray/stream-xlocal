<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import MediaDetails from './MediaDetails.vue';
import MediaGridPanel from './MediaGridPanel.vue';
import MediaUploadPanel from './MediaUploadPanel.vue';
import { useMediaLibrary } from './useMediaLibrary';
import type { MediaItem } from './useMediaLibrary';

/**
 * WordPress-style "Pustaka Media" dialog: upload tab + library grid with a
 * details column. `mode` decides what the main button does.
 */
const props = defineProps<{
    stationId: number;
    mode: 'insert' | 'featured';
    maxUploadMb: number;
}>();

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    choose: [item: MediaItem];
}>();

const library = useMediaLibrary(props.stationId);
const tab = ref<'upload' | 'library'>('library');
const selected = ref<MediaItem | null>(null);

watch(open, (isOpen) => {
    if (isOpen && !library.hasLoaded.value) {
        void library.loadMore();
    }
});

const actionLabel = computed(() =>
    props.mode === 'featured'
        ? 'news_admin.media.set_featured'
        : 'news_admin.media.insert',
);

function onUploaded(item: MediaItem): void {
    selected.value = item;
    tab.value = 'library';
}

function choose(): void {
    if (!selected.value) {
        return;
    }

    emit('choose', selected.value);
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex max-h-[92vh] w-[96vw] max-w-5xl flex-col gap-0 overflow-hidden bg-white p-0 text-gray-900 sm:max-w-5xl"
        >
            <DialogHeader class="border-b border-gray-200 px-5 py-4">
                <DialogTitle class="text-xl text-gray-900">
                    {{ $t('news_admin.media.title') }}
                </DialogTitle>
                <DialogDescription class="text-gray-600">
                    {{ $t('news_admin.media.description') }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="flex gap-1 border-b border-gray-200 px-5"
                role="tablist"
            >
                <button
                    v-for="name in ['upload', 'library'] as const"
                    :key="name"
                    type="button"
                    role="tab"
                    :aria-selected="tab === name"
                    class="-mb-px min-h-11 border-b-2 px-4 text-base font-semibold"
                    :class="
                        tab === name
                            ? 'border-blue-600 text-blue-700'
                            : 'border-transparent text-gray-600 hover:text-gray-900'
                    "
                    @click="tab = name"
                >
                    {{ $t(`news_admin.media.tab_${name}`) }}
                </button>
            </div>

            <div
                class="grid min-h-0 flex-1 overflow-y-auto md:grid-cols-[1fr_18rem]"
            >
                <div class="p-5">
                    <MediaUploadPanel
                        v-if="tab === 'upload'"
                        :upload="library.upload"
                        :max-upload-mb="maxUploadMb"
                        @uploaded="onUploaded"
                    />
                    <MediaGridPanel
                        v-else
                        :items="library.items.value"
                        :selected-id="selected?.id ?? null"
                        :is-loading="library.isLoading.value"
                        :has-more="library.hasMore()"
                        @select="(item) => (selected = item)"
                        @load-more="library.loadMore"
                    />
                </div>
                <aside
                    v-if="selected && tab === 'library'"
                    class="border-t border-gray-200 bg-gray-50 p-5 md:border-t-0 md:border-l"
                >
                    <MediaDetails
                        :item="selected"
                        :save-alt="library.saveAlt"
                        :remove="library.remove"
                        @alt-saved="(item) => (selected = item)"
                        @removed="selected = null"
                    />
                </aside>
            </div>

            <div
                class="flex justify-end border-t border-gray-200 bg-gray-50 px-5 py-3"
            >
                <button
                    type="button"
                    class="min-h-12 rounded-md bg-blue-600 px-6 text-base font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="!selected"
                    @click="choose"
                >
                    {{ $t(actionLabel) }}
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
