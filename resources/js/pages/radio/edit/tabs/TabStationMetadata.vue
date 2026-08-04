<script setup lang="ts">
import MetadataArtworkCard from './metadata/MetadataArtworkCard.vue';
import MetadataSongRequestsCard from './metadata/MetadataSongRequestsCard.vue';
import MetadataStreamConfig from './metadata/MetadataStreamConfig.vue';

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
    <div class="space-y-6">
        <!-- Metadata Stream & Sync Config -->
        <MetadataStreamConfig
            :form="form"
            :is-discovering-stream="isDiscoveringStream"
            @auto-discover="emit('autoDiscover')"
        />

        <!-- Artwork & Cover Image Card -->
        <MetadataArtworkCard
            :form="form"
            :cover-preview="coverPreview"
            @file-select="(e, field) => emit('fileSelect', e, field)"
            @remove-image="(field) => emit('removeImage', field)"
        />

        <!-- Song Requests & Track Table Card -->
        <MetadataSongRequestsCard
            :form="form"
            :songs-search="songsSearch"
            :request-error="requestError"
            :request-success="requestSuccess"
            :is-loading-songs="isLoadingSongs"
            :paginated-songs="paginatedSongs"
            :requesting-song-id="requestingSongId"
            :current-page="currentPage"
            :total-pages="totalPages"
            @update:songs-search="(val) => emit('update:songsSearch', val)"
            @filter-songs="emit('filterSongs')"
            @load-requestable-songs="emit('loadRequestableSongs')"
            @submit-song-request="(id) => emit('submitSongRequest', id)"
            @update:current-page="(page) => emit('update:currentPage', page)"
        />
    </div>
</template>
