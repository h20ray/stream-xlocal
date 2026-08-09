<script setup lang="ts">
import { Loader2, Wand2 } from '@lucide/vue';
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
import AutoConfigureMetadataDialog from '../../components/AutoConfigureMetadataDialog.vue';

const props = defineProps<{
    form: any;
    isDiscoveringStream?: boolean;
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
            <CardContent class="space-y-4 pt-4">
                <!-- API Integration (Base URL & Station Shortcode) -->
                <div
                    class="grid grid-cols-1 gap-4 border-b border-border pb-4 md:grid-cols-2"
                >
                    <div class="space-y-2">
                        <Label for="api-base-url">{{
                            $t('radio.stations.api_base_url')
                        }}</Label>
                        <Input
                            id="api-base-url"
                            v-model="form.api_base_url"
                            :placeholder="
                                $t('radio.stations.api_base_url_placeholder')
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="api-station-id">{{
                            $t('radio.stations.identifier_shortcode')
                        }}</Label>
                        <Input
                            id="api-station-id"
                            v-model="form.station_identifier"
                            :placeholder="
                                $t('radio.stations.identifier_placeholder')
                            "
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
                                    :placeholder="
                                        $t(
                                            'radio.stations.custom_title_placeholder',
                                        )
                                    "
                                />
                            </div>
                            <div class="space-y-2">
                                <Label for="custom-artist-name">{{
                                    $t('radio.stations.custom_artist')
                                }}</Label>
                                <Input
                                    id="custom-artist-name"
                                    v-model="form.settings_json.custom_artist"
                                    :placeholder="
                                        $t(
                                            'radio.stations.custom_artist_placeholder',
                                        )
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Realtime Metadata Method -->
                    <div class="space-y-4 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <label
                                    class="text-sm font-semibold text-foreground"
                                    >{{
                                        $t('radio.stations.realtime_metadata')
                                    }}</label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.stations.realtime_metadata_desc',
                                        )
                                    }}
                                </p>
                            </div>
                            <Select
                                :model-value="
                                    form.settings_json.metadata_method || 'auto'
                                "
                                @update:model-value="
                                    (v) =>
                                        (form.settings_json.metadata_method = v)
                                "
                            >
                                <SelectTrigger class="w-40 shrink-0">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="auto">{{
                                        $t(
                                            'radio.stations.metadata_method_auto',
                                        )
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
                                        $t(
                                            'radio.stations.metadata_method_polling',
                                        )
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <!-- Metadata Feature Checkboxes -->
                    <div class="space-y-4 pt-4">
                        <div class="flex items-center justify-between">
                            <Label
                                for="supports-metadata"
                                class="cursor-pointer font-medium"
                                >{{
                                    $t('radio.stations.supports_metadata_label')
                                }}</Label
                            >
                            <Checkbox
                                id="supports-metadata"
                                :key="
                                    form.supports_metadata
                                        ? 'meta-on'
                                        : 'meta-off'
                                "
                                :checked="form.supports_metadata"
                                @update:checked="
                                    (v) => (form.supports_metadata = v)
                                "
                            />
                        </div>
                        <div class="flex items-center justify-between">
                            <Label
                                for="supports-history"
                                class="cursor-pointer font-medium"
                                >{{
                                    $t('radio.stations.supports_history_label')
                                }}</Label
                            >
                            <Checkbox
                                id="supports-history"
                                :key="
                                    form.supports_history
                                        ? 'hist-on'
                                        : 'hist-off'
                                "
                                :checked="form.supports_history"
                                @update:checked="
                                    (v) => (form.supports_history = v)
                                "
                            />
                        </div>
                        <div class="flex items-center justify-between">
                            <Label
                                for="supports-listeners"
                                class="cursor-pointer font-medium"
                                >{{
                                    $t(
                                        'radio.stations.supports_listeners_label',
                                    )
                                }}</Label
                            >
                            <Checkbox
                                id="supports-listeners"
                                :key="
                                    form.supports_listeners
                                        ? 'list-on'
                                        : 'list-off'
                                "
                                :checked="form.supports_listeners"
                                @update:checked="
                                    (v) => (form.supports_listeners = v)
                                "
                            />
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
