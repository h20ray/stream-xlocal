<script setup lang="ts">
import TabStationMetadata from './TabStationMetadata.vue';

defineProps<{
    form: any;
    station: any;
    isDiscoveringStream?: boolean;
    coverPreview?: string | null;
    songsSearch?: string;
    requestError?: string | null;
    requestSuccess?: string | null;
    isLoadingSongs?: boolean;
    filteredSongs?: any[];
    paginatedSongs?: any[];
    requestingSongId?: string | null;
    currentPage?: number;
    totalPages?: number;
    perPage?: number;
}>();

const emit = defineEmits<{
    (e: 'autoDiscover'): void;
    (e: 'fileSelect', event: Event, field: string): void;
    (e: 'removeImage', field: string): void;
    (e: 'update:songsSearch', val: string): void;
    (e: 'filterSongs'): void;
    (e: 'loadRequestableSongs'): void;
    (e: 'submitSongRequest', requestId: string): void;
    (e: 'update:currentPage', page: number): void;
}>();
</script>

<template>
    <TabStationMetadata
        :form="form"
        :station="station"
        :is-discovering-stream="isDiscoveringStream"
        :cover-preview="coverPreview"
        :songs-search="songsSearch"
        :request-error="requestError"
        :request-success="requestSuccess"
        :is-loading-songs="isLoadingSongs"
        :filtered-songs="filteredSongs"
        :paginated-songs="paginatedSongs"
        :requesting-song-id="requestingSongId"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        @auto-discover="emit('autoDiscover')"
        @file-select="(e, f) => emit('fileSelect', e, f)"
        @remove-image="(f) => emit('removeImage', f)"
        @update:songs-search="(v) => emit('update:songsSearch', v)"
        @filter-songs="emit('filterSongs')"
        @load-requestable-songs="emit('loadRequestableSongs')"
        @submit-song-request="(id) => emit('submitSongRequest', id)"
        @update:current-page="(p) => emit('update:currentPage', p)"
    />
</template>
