<script setup lang="ts">
import {
    Image as ImageIcon,
    Loader2,
    Music,
    RefreshCw,
    Search,
    Trash2,
    Upload,
    Wand2,
} from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AutoConfigureMetadataDialog from '../components/AutoConfigureMetadataDialog.vue';

const props = defineProps<{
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

const showAutoConfigModal = ref(false);

function handleApplyAutoConfig(config: any) {
    if (config.api_base_url) {
        props.form.api_base_url = config.api_base_url;
    }

    if (config.station_identifier) {
        props.form.station_identifier = config.station_identifier;
    }

    if (typeof config.supports_history === 'boolean') {
        props.form.supports_history = config.supports_history;
    }

    if (typeof config.supports_listeners === 'boolean') {
        props.form.supports_listeners = config.supports_listeners;
    }

    if (typeof config.supports_artwork === 'boolean') {
        props.form.supports_artwork = config.supports_artwork;
    }

    if (typeof config.supports_requests === 'boolean') {
        props.form.supports_requests = config.supports_requests;
    }

    if (typeof config.supports_metadata === 'boolean') {
        props.form.supports_metadata = config.supports_metadata;
    }

    if (config.provider) {
        props.form.provider = config.provider;
    }
}
</script>

<template>
    <div class="space-y-4">
        <!-- Auto-Configure Metadata Modal Dialog -->
        <AutoConfigureMetadataDialog
            v-model:open="showAutoConfigModal"
            :stream-url="form.stream_url"
            :api-base-url="form.api_base_url"
            :provider="form.provider"
            @apply="handleApplyAutoConfig"
        />

        <!-- Metadata Sync Card -->
        <Card class="border-border bg-card">
            <CardHeader
                class="flex flex-row items-center justify-between border-b border-border py-4"
            >
                <div class="space-y-1">
                    <CardTitle>{{
                        $t('radio.stations.metadata_sync')
                    }}</CardTitle>
                    <CardDescription>{{
                        $t('radio.stations.metadata_sync_desc')
                    }}</CardDescription>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    class="size-9 shrink-0"
                    :title="$t('radio.stations.auto_configure_magic')"
                    :disabled="isDiscoveringStream"
                    @click="showAutoConfigModal = true"
                >
                    <Loader2
                        v-if="isDiscoveringStream"
                        class="size-4 animate-spin text-primary"
                    />
                    <Wand2 v-else class="size-4 text-primary" />
                    <span class="sr-only">{{
                        $t('radio.stations.auto_configure_magic')
                    }}</span>
                </Button>
            </CardHeader>
            <CardContent class="space-y-4">
                <!-- API Integration (Base URL & Station Shortcode) -->
                <div
                    class="grid grid-cols-1 gap-4 border-b pb-4 md:grid-cols-2"
                >
                    <div class="space-y-2">
                        <Label for="api-base-url">{{
                            $t('radio.stations.api_base_url')
                        }}</Label>
                        <Input
                            id="api-base-url"
                            v-model="form.api_base_url"
                            placeholder="https://stream.xlocal.id"
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="api-station-id">{{
                            $t('radio.stations.identifier_shortcode')
                        }}</Label>
                        <Input
                            id="api-station-id"
                            v-model="form.station_identifier"
                            placeholder="xlocal"
                        />
                    </div>
                </div>

                <div class="divide-y divide-border">
                    <!-- Metadata Source Mode -->
                    <div class="space-y-4 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <label
                                    class="text-sm font-semibold text-foreground"
                                    >{{
                                        $t(
                                            'radio.stations.metadata_source_mode',
                                        )
                                    }}</label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.metadata_source_mode_desc',
                                        )
                                    }}
                                </p>
                            </div>
                            <Select
                                :model-value="
                                    form.settings_json.metadata_source || 'auto'
                                "
                                @update:model-value="
                                    (v) =>
                                        (form.settings_json.metadata_source = v)
                                "
                            >
                                <SelectTrigger class="w-64 shrink-0">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="auto">{{
                                        $t(
                                            'radio.stations.metadata_source_auto',
                                        )
                                    }}</SelectItem>
                                    <SelectItem value="api_base_url">{{
                                        $t(
                                            'radio.stations.metadata_source_api_base_url',
                                        )
                                    }}</SelectItem>
                                    <SelectItem value="stream_url">{{
                                        $t(
                                            'radio.stations.metadata_source_stream_url',
                                        )
                                    }}</SelectItem>
                                    <SelectItem value="custom">{{
                                        $t(
                                            'radio.stations.metadata_source_custom',
                                        )
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Custom Branding Fields if source === 'custom' -->
                        <div
                            v-if="
                                form.settings_json.metadata_source === 'custom'
                            "
                            class="grid grid-cols-1 gap-4 rounded-lg border border-border bg-muted/20 p-4 md:grid-cols-2"
                        >
                            <div class="space-y-2">
                                <Label for="custom-song-title">{{
                                    $t('radio.stations.custom_title')
                                }}</Label>
                                <Input
                                    id="custom-song-title"
                                    v-model="form.settings_json.custom_title"
                                    placeholder="e.g. xLocal Live Stream"
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="custom-artist-name">{{
                                    $t('radio.stations.custom_artist')
                                }}</Label>
                                <Input
                                    id="custom-artist-name"
                                    v-model="form.settings_json.custom_artist"
                                    placeholder="e.g. Tujuhcahaya FM"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-4">
                        <div>
                            <label
                                class="text-sm font-semibold text-foreground"
                                >{{
                                    $t('radio.stations.realtime_metadata')
                                }}</label
                            >
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t('radio.stations.realtime_metadata_desc')
                                }}
                            </p>
                        </div>
                        <Select
                            :model-value="
                                form.settings_json.metadata_method || 'auto'
                            "
                            @update:model-value="
                                (v) => (form.settings_json.metadata_method = v)
                            "
                        >
                            <SelectTrigger class="w-40 shrink-0">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="auto">{{
                                    $t('radio.stations.metadata_method_auto')
                                }}</SelectItem>
                                <SelectItem value="websocket">{{
                                    $t(
                                        'radio.stations.metadata_method_websocket',
                                    )
                                }}</SelectItem>
                                <SelectItem value="sse">{{
                                    $t('radio.stations.metadata_method_sse')
                                }}</SelectItem>
                                <SelectItem value="polling">{{
                                    $t('radio.stations.metadata_method_polling')
                                }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="flex items-center justify-between py-4">
                        <div>
                            <label
                                class="text-sm font-semibold text-foreground"
                                >{{
                                    $t('radio.stations.history_tracking')
                                }}</label
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.stations.history_tracking_desc') }}
                            </p>
                        </div>
                        <Checkbox
                            v-model:checked="form.supports_history"
                            :key="
                                form.supports_history ? 'enabled' : 'disabled'
                            "
                        />
                    </div>

                    <div class="space-y-4 py-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <label
                                    class="text-sm font-semibold text-foreground"
                                    >{{
                                        $t(
                                            'radio.stations.listeners_count_sync',
                                        )
                                    }}</label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.listeners_count_sync_desc',
                                        )
                                    }}
                                </p>
                            </div>
                            <Checkbox
                                v-model:checked="form.supports_listeners"
                                :key="
                                    form.supports_listeners
                                        ? 'enabled'
                                        : 'disabled'
                                "
                            />
                        </div>

                        <!-- Decoupled Listener Source & Stats URL -->
                        <div
                            v-if="form.supports_listeners"
                            class="space-y-3 rounded-lg border border-border bg-muted/20 p-4"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <label
                                        class="text-xs font-semibold text-foreground"
                                        >{{
                                            $t('radio.stations.listener_source')
                                        }}</label
                                    >
                                </div>
                                <Select
                                    :model-value="
                                        form.settings_json.listener_source ||
                                        'api_base_url'
                                    "
                                    @update:model-value="
                                        (v) =>
                                            (form.settings_json.listener_source =
                                                v)
                                    "
                                >
                                    <SelectTrigger
                                        class="h-8 w-64 shrink-0 text-xs"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="api_base_url">{{
                                            $t(
                                                'radio.stations.listener_source_api',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="stream_url">{{
                                            $t(
                                                'radio.stations.listener_source_stream',
                                            )
                                        }}</SelectItem>
                                        <SelectItem value="custom">{{
                                            $t(
                                                'radio.stations.listener_source_custom',
                                            )
                                        }}</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div
                                v-if="
                                    form.settings_json.listener_source ===
                                    'custom'
                                "
                                class="space-y-1.5 border-t border-border/60 pt-2"
                            >
                                <Label
                                    for="listener-stats-url"
                                    class="text-xs"
                                    >{{
                                        $t('radio.stations.listener_stats_url')
                                    }}</Label
                                >
                                <Input
                                    id="listener-stats-url"
                                    v-model="
                                        form.settings_json.listener_stats_url
                                    "
                                    :placeholder="
                                        $t(
                                            'radio.stations.listener_stats_url_placeholder',
                                        )
                                    "
                                    class="h-8 text-xs"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Track Artwork Card -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.artwork_settings')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.artwork_settings_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.artwork_enabled')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.supports_artwork_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_artwork"
                        :key="form.supports_artwork ? 'enabled' : 'disabled'"
                    />
                </div>

                <div class="space-y-2">
                    <Label for="artwork-source">{{
                        $t('radio.stations.artwork_source')
                    }}</Label>
                    <Select
                        :model-value="
                            form.settings_json.artwork_source || 'auto'
                        "
                        @update:model-value="
                            (v) => (form.settings_json.artwork_source = v)
                        "
                    >
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="
                                    $t('radio.stations.select_source')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="auto">{{
                                $t('radio.stations.artwork_auto')
                            }}</SelectItem>
                            <SelectItem value="api_base_url">{{
                                $t('radio.stations.artwork_api_base_url')
                            }}</SelectItem>
                            <SelectItem value="itunes">{{
                                $t('radio.stations.artwork_itunes')
                            }}</SelectItem>
                            <SelectItem value="custom">{{
                                $t('radio.stations.artwork_custom')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Fallback Artwork Upload & URL -->
                <div class="space-y-3 border-t border-border pt-2">
                    <Label for="default-artwork">{{
                        $t('radio.stations.fallback_artwork_url')
                    }}</Label>

                    <div class="flex items-center gap-4">
                        <div
                            class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="
                                    coverPreview ||
                                    form.settings_json.default_artwork_url
                                "
                                :src="
                                    coverPreview ||
                                    form.settings_json.default_artwork_url
                                "
                                class="size-full object-cover"
                                alt="Fallback artwork preview"
                            />
                            <ImageIcon
                                v-else
                                class="size-6 text-muted-foreground"
                            />
                        </div>
                        <div class="flex-1 space-y-2">
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="relative cursor-pointer overflow-hidden"
                                >
                                    <Upload class="mr-1 size-3" />
                                    <span>{{
                                        $t(
                                            'radio.stations.upload_fallback_artwork',
                                        )
                                    }}</span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            emit('fileSelect', $event, 'cover')
                                        "
                                    />
                                </Button>
                                <Button
                                    v-if="
                                        coverPreview ||
                                        form.settings_json.default_artwork_url
                                    "
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-red-500 hover:text-red-600"
                                    @click="emit('removeImage', 'cover')"
                                >
                                    <Trash2 class="size-3" />
                                </Button>
                            </div>
                            <Input
                                id="default-artwork"
                                v-model="form.settings_json.default_artwork_url"
                                :placeholder="
                                    $t(
                                        'radio.stations.default_artwork_placeholder',
                                    )
                                "
                            />
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Song Requests Card -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{ $t('radio.stations.song_requests') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.song_requests_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.enable_song_requests')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.enable_song_requests_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_requests"
                        :key="form.supports_requests ? 'enabled' : 'disabled'"
                    />
                </div>

                <div v-if="form.supports_requests" class="space-y-4 pt-4">
                    <!-- Location Restriction Settings -->
                    <div
                        class="flex items-center justify-between border-b pb-4"
                    >
                        <div>
                            <Label
                                class="text-sm font-semibold text-foreground"
                                >{{
                                    $t(
                                        'radio.stations.enable_location_restriction',
                                    )
                                }}</Label
                            >
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t(
                                        'radio.stations.enable_location_restriction_desc',
                                    )
                                }}
                            </p>
                        </div>
                        <Checkbox
                            v-model:checked="
                                form.settings_json
                                    .request_location_restriction_enabled
                            "
                            :key="
                                form.settings_json
                                    .request_location_restriction_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                        />
                    </div>

                    <div
                        v-if="
                            form.settings_json
                                .request_location_restriction_enabled
                        "
                        class="grid grid-cols-1 gap-4 border-b pb-4 md:grid-cols-3"
                    >
                        <div class="space-y-2">
                            <Label for="latitude">{{
                                $t('radio.stations.latitude')
                            }}</Label>
                            <Input
                                id="latitude"
                                type="number"
                                step="any"
                                v-model="form.settings_json.latitude"
                                :placeholder="
                                    $t('radio.stations.latitude_placeholder')
                                "
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="longitude">{{
                                $t('radio.stations.longitude')
                            }}</Label>
                            <Input
                                id="longitude"
                                type="number"
                                step="any"
                                v-model="form.settings_json.longitude"
                                :placeholder="
                                    $t('radio.stations.longitude_placeholder')
                                "
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="radius_meters">{{
                                $t('radio.stations.radius_meters')
                            }}</Label>
                            <Input
                                id="radius_meters"
                                type="number"
                                v-model="form.settings_json.radius_meters"
                                :placeholder="
                                    $t(
                                        'radio.stations.radius_meters_placeholder',
                                    )
                                "
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <Search
                                class="absolute top-2.5 left-3 size-4 text-muted-foreground"
                            />
                            <Input
                                :model-value="songsSearch"
                                :placeholder="
                                    $t(
                                        'radio.stations.search_requestable_placeholder',
                                    )
                                "
                                class="pl-9"
                                @update:model-value="
                                    emit(
                                        'update:songsSearch',
                                        $event as string,
                                    );
                                    emit('filterSongs');
                                "
                            />
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            @click="emit('loadRequestableSongs')"
                        >
                            <RefreshCw class="size-4" />
                        </Button>
                    </div>

                    <div
                        v-if="requestError"
                        class="rounded-lg bg-red-500/10 p-3 text-sm text-red-500"
                    >
                        {{ requestError }}
                    </div>
                    <div
                        v-if="requestSuccess"
                        class="rounded-lg bg-green-500/10 p-3 text-sm text-green-500"
                    >
                        {{ requestSuccess }}
                    </div>

                    <div v-if="isLoadingSongs" class="flex justify-center py-8">
                        <Loader2 class="size-6 animate-spin text-primary" />
                    </div>
                    <div
                        v-else-if="!filteredSongs || filteredSongs.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        {{ $t('radio.stations.requests.no_requests') }}
                    </div>
                    <div v-else class="space-y-4">
                        <div
                            class="divide-y divide-border overflow-hidden rounded-lg border bg-card"
                        >
                            <div
                                v-for="song in paginatedSongs"
                                :key="song.request_id"
                                class="flex items-center justify-between gap-4 p-3 transition-colors hover:bg-muted/40"
                            >
                                <div
                                    class="flex min-w-0 flex-1 items-center gap-3"
                                >
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border/40 bg-muted"
                                    >
                                        <img
                                            v-if="song.art"
                                            :src="song.art"
                                            :alt="song.title"
                                            class="size-full object-cover"
                                        />
                                        <Music
                                            v-else
                                            class="size-5 text-muted-foreground/30"
                                        />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h4
                                            class="truncate text-sm font-semibold text-foreground"
                                        >
                                            {{ song.title }}
                                        </h4>
                                        <p
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ song.artist }}
                                        </p>
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        requestingSongId === song.request_id
                                    "
                                    @click="
                                        emit(
                                            'submitSongRequest',
                                            song.request_id,
                                        )
                                    "
                                >
                                    <Loader2
                                        v-if="
                                            requestingSongId === song.request_id
                                        "
                                        class="size-3.5 animate-spin"
                                    />
                                    <Music v-else class="mr-1.5 size-3.5" />
                                    <span>{{
                                        $t('radio.stations.requests.submit')
                                    }}</span>
                                </Button>
                            </div>
                        </div>

                        <!-- Pagination Controls -->
                        <div
                            v-if="totalPages && totalPages > 1"
                            class="flex flex-col items-center justify-between gap-3 pt-2 sm:flex-row"
                        >
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t(
                                        'radio.stations.requests.pagination_showing',
                                        {
                                            from:
                                                ((currentPage || 1) - 1) *
                                                    (perPage || 10) +
                                                1,
                                            to: Math.min(
                                                (currentPage || 1) *
                                                    (perPage || 10),
                                                filteredSongs.length,
                                            ),
                                            total: filteredSongs.length,
                                        },
                                    )
                                }}
                            </p>
                            <div class="flex items-center gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="currentPage === 1"
                                    @click="
                                        emit(
                                            'update:currentPage',
                                            (currentPage || 1) - 1,
                                        )
                                    "
                                >
                                    {{ $t('common.pagination.previous') }}
                                </Button>
                                <span class="px-2 text-xs font-medium">{{
                                    $t('common.pagination.page_of', {
                                        page: currentPage,
                                        total: totalPages,
                                    })
                                }}</span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="currentPage === totalPages"
                                    @click="
                                        emit(
                                            'update:currentPage',
                                            (currentPage || 1) + 1,
                                        )
                                    "
                                >
                                    {{ $t('common.pagination.next') }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Live Metadata View -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.live_now_playing')
                }}</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-lg border bg-muted/10 p-4">
                        <span
                            class="block text-xs font-semibold text-muted-foreground uppercase"
                            >{{ $t('radio.stations.title_field') }}</span
                        >
                        <span class="mt-1 block text-lg font-bold">{{
                            station.data.metadata?.title ||
                            $t('radio.stations.offline')
                        }}</span>
                    </div>
                    <div class="rounded-lg border bg-muted/10 p-4">
                        <span
                            class="block text-xs font-semibold text-muted-foreground uppercase"
                            >{{ $t('radio.stations.artist_field') }}</span
                        >
                        <span class="mt-1 block text-lg font-bold">{{
                            station.data.metadata?.artist ||
                            $t('radio.stations.offline')
                        }}</span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
