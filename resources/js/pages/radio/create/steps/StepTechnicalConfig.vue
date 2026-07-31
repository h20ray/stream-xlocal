<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
}>();
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-2 text-center">
            <h2 class="text-xl font-semibold">
                {{ $t('radio.stations.wizard.step_3') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('radio.stations.wizard.step_3_desc') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
            <!-- Discovered details -->
            <div class="space-y-4">
                <h3 class="border-b pb-2 font-semibold text-foreground">
                    {{ $t('radio.stations.wizard.technical_config') }}
                </h3>

                <div class="space-y-2">
                    <Label for="api-base-url-3">{{
                        $t('radio.stations.api_base_url')
                    }}</Label>
                    <Input
                        id="api-base-url-3"
                        v-model="form.api_base_url"
                        :placeholder="
                            $t(
                                'radio.stations.wizard.api_base_url_placeholder',
                            )
                        "
                    />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="station-id-3">{{
                            $t('radio.stations.wizard.station_shortcode')
                        }}</Label>
                        <Input
                            id="station-id-3"
                            v-model="form.station_identifier"
                            :placeholder="
                                $t(
                                    'radio.stations.wizard.station_shortcode_placeholder',
                                )
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="mount-name">{{
                            $t('radio.stations.mount_point')
                        }}</Label>
                        <Input
                            id="mount-name"
                            v-model="form.mount_name"
                            :placeholder="
                                $t(
                                    'radio.stations.wizard.mount_point_placeholder',
                                )
                            "
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="codec">{{
                            $t('radio.stations.codec')
                        }}</Label>
                        <Input
                            id="codec"
                            v-model="form.codec"
                            :placeholder="
                                $t('radio.stations.wizard.codec_placeholder')
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="bitrate">{{
                            $t('radio.stations.bitrate')
                        }}</Label>
                        <Input
                            id="bitrate"
                            type="number"
                            v-model.number="form.bitrate"
                        />
                    </div>
                </div>
            </div>

            <!-- Feature switches -->
            <div
                class="space-y-4 rounded-lg border border-border bg-muted/20 p-4"
            >
                <h3 class="border-b pb-2 font-semibold text-foreground">
                    {{ $t('radio.stations.wizard.integrations_features') }}
                </h3>

                <div
                    class="flex items-center justify-between border-b border-border/40 py-2"
                >
                    <div>
                        <label class="text-sm font-medium">{{
                            $t('radio.stations.realtime_metadata')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.realtime_metadata_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_metadata"
                        :key="form.supports_metadata ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    v-if="form.provider === 'azuracast'"
                    class="flex items-center justify-between border-b border-border/40 py-2"
                >
                    <div>
                        <label class="text-sm font-medium">{{
                            $t('radio.stations.history_tracking')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.history_tracking_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_history"
                        :key="form.supports_history ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    class="flex items-center justify-between border-b border-border/40 py-2"
                >
                    <div>
                        <label class="text-sm font-medium">{{
                            $t('radio.stations.wizard.artwork_display')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'radio.stations.wizard.artwork_display_desc',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_artwork"
                        :key="form.supports_artwork ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    v-if="form.provider === 'azuracast'"
                    class="flex items-center justify-between border-b border-border/40 py-2"
                >
                    <div>
                        <label class="text-sm font-medium">{{
                            $t('radio.stations.listeners_count_sync')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t('radio.stations.listeners_count_sync_desc')
                            }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_listeners"
                        :key="form.supports_listeners ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    v-if="form.provider === 'azuracast'"
                    class="flex items-center justify-between border-b border-border/40 py-2"
                >
                    <div>
                        <label class="text-sm font-medium">{{
                            $t('radio.stations.song_requests')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t('radio.stations.wizard.song_requests_desc')
                            }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="form.supports_requests"
                        :key="form.supports_requests ? 'enabled' : 'disabled'"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
