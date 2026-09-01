<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import GeoIpCard from '@/pages/radio/settings/GeoIpCard.vue';
import type { GeoIpDatabaseInfo } from '@/pages/radio/settings/GeoIpCard.vue';
import { update as radioSettingsUpdate } from '@/routes/admin/radio/settings';

export type { GeoIpDatabaseInfo } from '@/pages/radio/settings/GeoIpCard.vue';

export interface SettingsData {
    radio_cache_ttl: number;
    radio_health_interval: number;
    radio_metadata_interval: number;
    radio_request_timeout: number;
    radio_retry_count: number;
    radio_stream_protection_enabled?: boolean;
    radio_stream_offloading_enabled?: boolean;
    radio_geoip_enabled?: boolean;
    radio_cs_whatsapp_number?: string;
    genius_api_token?: string;
    maxmind_license_key?: string;
    geoip_database?: GeoIpDatabaseInfo;
}

const props = defineProps<{
    settings: SettingsData;
}>();

const form = useForm({
    radio_cache_ttl: props.settings.radio_cache_ttl,
    radio_health_interval: props.settings.radio_health_interval,
    radio_metadata_interval: props.settings.radio_metadata_interval,
    radio_request_timeout: props.settings.radio_request_timeout,
    radio_retry_count: props.settings.radio_retry_count,
    radio_stream_protection_enabled:
        props.settings.radio_stream_protection_enabled ?? true,
    radio_stream_offloading_enabled:
        props.settings.radio_stream_offloading_enabled ?? false,
    radio_geoip_enabled: props.settings.radio_geoip_enabled ?? true,
    radio_cs_whatsapp_number:
        props.settings.radio_cs_whatsapp_number ?? '+62 896-1529-7777',
    genius_api_token: props.settings.genius_api_token ?? '',
    maxmind_license_key: props.settings.maxmind_license_key ?? '',
});

function submit() {
    form.post(radioSettingsUpdate.url());
}
</script>

<template>
    <div>
        <Head :title="$t('radio.settings.title')" />

        <div class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-3xl font-bold tracking-tight text-foreground"
                    >
                        {{ $t('radio.settings.title') }}
                    </h1>
                    <p class="text-muted-foreground">
                        {{ $t('radio.settings.page_description') }}
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{
                        form.processing
                            ? $t('common.states.saving')
                            : $t('common.actions.save')
                    }}
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Sync & Scheduling -->
                <Card class="border-border bg-card">
                    <CardContent class="space-y-4 pt-6">
                        <div class="space-y-2">
                            <Label for="cache-ttl">{{
                                $t('radio.settings.cache_ttl')
                            }}</Label>
                            <Input
                                id="cache-ttl"
                                type="number"
                                v-model.number="form.radio_cache_ttl"
                                min="1"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.settings.cache_ttl_desc') }}
                            </p>
                            <InputError
                                :message="form.errors.radio_cache_ttl"
                            />
                        </div>

                        <div class="space-y-2">
                            <Label for="metadata-interval">{{
                                $t('radio.settings.metadata_interval')
                            }}</Label>
                            <Input
                                id="metadata-interval"
                                type="number"
                                v-model.number="form.radio_metadata_interval"
                                min="1"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t('radio.settings.metadata_interval_desc')
                                }}
                            </p>
                            <InputError
                                :message="form.errors.radio_metadata_interval"
                            />
                        </div>

                        <div class="space-y-2">
                            <Label for="health-interval">{{
                                $t('radio.settings.health_interval')
                            }}</Label>
                            <Input
                                id="health-interval"
                                type="number"
                                v-model.number="form.radio_health_interval"
                                min="5"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.settings.health_interval_desc') }}
                            </p>
                            <InputError
                                :message="form.errors.radio_health_interval"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Stream Security & Offloading -->
                <Card class="border-border bg-card">
                    <CardContent class="space-y-4 pt-6">
                        <div
                            class="flex items-start gap-3 rounded-lg border p-4 hover:bg-muted/10"
                        >
                            <Checkbox
                                id="radio_stream_protection_enabled"
                                :checked="form.radio_stream_protection_enabled"
                                :key="
                                    form.radio_stream_protection_enabled
                                        ? 'prot-enabled'
                                        : 'prot-disabled'
                                "
                                @update:checked="
                                    (checked: boolean | 'indeterminate') => {
                                        form.radio_stream_protection_enabled =
                                            checked === true;
                                    }
                                "
                            />
                            <div class="space-y-1">
                                <Label
                                    for="radio_stream_protection_enabled"
                                    class="cursor-pointer text-sm font-semibold"
                                >
                                    {{ $t('radio.settings.stream_protection') }}
                                </Label>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.settings.stream_protection_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-3 rounded-lg border p-4 hover:bg-muted/10"
                        >
                            <Checkbox
                                id="radio_stream_offloading_enabled"
                                :checked="form.radio_stream_offloading_enabled"
                                :key="
                                    form.radio_stream_offloading_enabled
                                        ? 'off-enabled'
                                        : 'off-disabled'
                                "
                                @update:checked="
                                    (checked: boolean | 'indeterminate') => {
                                        form.radio_stream_offloading_enabled =
                                            checked === true;
                                    }
                                "
                            />
                            <div class="space-y-1">
                                <Label
                                    for="radio_stream_offloading_enabled"
                                    class="cursor-pointer text-sm font-semibold"
                                >
                                    {{ $t('radio.settings.stream_offloading') }}
                                </Label>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.settings.stream_offloading_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Network & Retry -->
                <Card class="border-border bg-card">
                    <CardContent class="space-y-4 pt-6">
                        <div class="space-y-2">
                            <Label for="request-timeout">{{
                                $t('radio.settings.request_timeout')
                            }}</Label>
                            <Input
                                id="request-timeout"
                                type="number"
                                v-model.number="form.radio_request_timeout"
                                min="1"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.settings.request_timeout_desc') }}
                            </p>
                            <InputError
                                :message="form.errors.radio_request_timeout"
                            />
                        </div>

                        <div class="space-y-2">
                            <Label for="retry-count">{{
                                $t('radio.settings.retry_count')
                            }}</Label>
                            <Input
                                id="retry-count"
                                type="number"
                                v-model.number="form.radio_retry_count"
                                min="0"
                                required
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.settings.retry_count_desc') }}
                            </p>
                            <InputError
                                :message="form.errors.radio_retry_count"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Customer Support -->
                <Card class="border-border bg-card">
                    <CardHeader>
                        <CardTitle>{{
                            $t('radio.settings.customer_support')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="cs-whatsapp-number">{{
                                $t('radio.settings.cs_whatsapp_number')
                            }}</Label>
                            <Input
                                id="cs-whatsapp-number"
                                type="text"
                                v-model="form.radio_cs_whatsapp_number"
                                :placeholder="
                                    $t(
                                        'radio.settings.cs_whatsapp_number_placeholder',
                                    )
                                "
                            />
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t('radio.settings.cs_whatsapp_number_desc')
                                }}
                            </p>
                            <InputError
                                :message="form.errors.radio_cs_whatsapp_number"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- API Keys -->
                <Card class="border-border bg-card">
                    <CardHeader>
                        <CardTitle>{{
                            $t('radio.settings.api_keys')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="genius-api-token">{{
                                $t('radio.settings.genius_api_token')
                            }}</Label>
                            <Input
                                id="genius-api-token"
                                type="text"
                                v-model="form.genius_api_token"
                                :placeholder="
                                    $t('radio.settings.genius_api_token')
                                "
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.settings.genius_api_token_desc') }}
                            </p>
                            <InputError
                                :message="form.errors.genius_api_token"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- IP Geolocation (MaxMind GeoLite2) -->
                <GeoIpCard
                    :form="form"
                    :geoip-database="settings.geoip_database"
                />
            </div>
        </div>
    </div>
</template>
