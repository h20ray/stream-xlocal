<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    Download,
    Globe,
    Loader2,
    Search,
} from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export interface GeoIpDatabaseInfo {
    exists: boolean;
    path: string;
    size_bytes: number;
    size_formatted: string;
    last_modified: string | null;
    license_key_configured: boolean;
    enabled: boolean;
}

export interface GeoIpTestResult {
    ip: string;
    is_public: boolean;
    success: boolean;
    location?: {
        city_name?: string | null;
        region_name?: string | null;
        country_name?: string | null;
        country_code?: string | null;
        latitude?: number | null;
        longitude?: number | null;
    } | null;
    error?: string | null;
}

const props = defineProps<{
    form: any;
    geoipDatabase?: GeoIpDatabaseInfo;
}>();

const currentDbInfo = ref<GeoIpDatabaseInfo | undefined>(props.geoipDatabase);
const isDownloading = ref(false);
const downloadMessage = ref<string | null>(null);
const downloadError = ref<string | null>(null);

const testIpInput = ref('');
const isTesting = ref(false);
const testResult = ref<GeoIpTestResult | null>(null);

function csrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content || ''
    );
}

interface DownloadResponse {
    success: boolean;
    message?: string;
    output?: string;
    downloading?: boolean;
    database?: GeoIpDatabaseInfo;
}

interface StatusResponse {
    database?: GeoIpDatabaseInfo;
    last_updated?: string | null;
    downloading: boolean;
}

function errorMessage(e: unknown, fallback: string): string {
    if (e instanceof Error && e.message) {
        return e.message;
    }

    if (typeof e === 'object' && e !== null && 'message' in e) {
        return String((e as { message: unknown }).message) || fallback;
    }

    return fallback;
}

async function downloadGeoIpDatabase() {
    isDownloading.value = true;
    downloadMessage.value = null;
    downloadError.value = null;

    try {
        const response = await fetch('/admin/radio/geoip/download', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                license_key: props.form.maxmind_license_key || undefined,
            }),
        });

        const data = (await response.json()) as DownloadResponse;

        if (response.ok && data.success) {
            downloadMessage.value = data.message || '';

            if (data.database) {
                currentDbInfo.value = data.database;
            }

            // The download runs as a queued job; poll status until the
            // `downloading` flag clears, keeping the button disabled meanwhile.
            await pollDownloadStatus();
        } else {
            downloadError.value =
                data.output || data.message || 'Failed to download database.';
        }
    } catch (e: unknown) {
        downloadError.value = errorMessage(e, 'Network request failed.');
    } finally {
        isDownloading.value = false;
        stopStatusPolling();
    }
}

let statusPollTimer: ReturnType<typeof setInterval> | null = null;

function stopStatusPolling() {
    if (statusPollTimer) {
        clearInterval(statusPollTimer);
        statusPollTimer = null;
    }
}

/**
 * Poll the GeoIP status endpoint until the queued download finishes.
 *
 * Returns a promise that resolves when the job completes (or is cancelled),
 * so the caller can keep the button disabled for the whole duration.
 */
function pollDownloadStatus(): Promise<void> {
    stopStatusPolling();

    return new Promise((resolve) => {
        statusPollTimer = setInterval(async () => {
            try {
                const response = await fetch('/admin/radio/geoip/status', {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    credentials: 'same-origin',
                });

                const data = (await response.json()) as StatusResponse;

                if (data.downloading === false) {
                    stopStatusPolling();
                    downloadMessage.value = 'Database update complete.';

                    if (data.database) {
                        currentDbInfo.value = data.database;
                    }

                    resolve();

                    return;
                }

                downloadMessage.value = 'Downloading database...';
            } catch (e: unknown) {
                stopStatusPolling();
                downloadError.value = errorMessage(
                    e,
                    'Failed to check download status.',
                );
                resolve();
            }
        }, 3000);
    });
}

onBeforeUnmount(stopStatusPolling);

async function runIpTest() {
    isTesting.value = true;
    testResult.value = null;

    try {
        const response = await fetch('/admin/radio/geoip/test', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                ip: testIpInput.value.trim() || undefined,
            }),
        });

        const data = (await response.json()) as GeoIpTestResult;
        testResult.value = data;
    } catch (e: unknown) {
        testResult.value = {
            ip: '',
            is_public: false,
            success: false,
            error: errorMessage(e, 'Failed to perform lookup test.'),
        };
    } finally {
        isTesting.value = false;
    }
}
</script>

<template>
    <Card class="border-border bg-card lg:col-span-2">
        <CardHeader>
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    <CardTitle class="flex items-center gap-2">
                        <Globe class="size-5 text-primary" />
                        {{ $t('radio.settings.geoip_card_title') }}
                    </CardTitle>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.settings.geoip_card_desc') }}
                    </p>
                </div>
                <Badge
                    :variant="currentDbInfo?.exists ? 'default' : 'destructive'"
                    class="flex items-center gap-1.5"
                >
                    <CheckCircle2
                        v-if="currentDbInfo?.exists"
                        class="size-3.5"
                    />
                    <AlertCircle v-else class="size-3.5" />
                    {{
                        currentDbInfo?.exists
                            ? $t('radio.settings.geoip_status_installed', {
                                  size: currentDbInfo.size_formatted,
                              })
                            : $t('radio.settings.geoip_status_missing')
                    }}
                </Badge>
            </div>
        </CardHeader>
        <CardContent class="space-y-6">
            <!-- Enable Geolocation Toggle -->
            <div
                class="flex items-start gap-3 rounded-lg border p-4 hover:bg-muted/10"
            >
                <Checkbox
                    id="radio_geoip_enabled"
                    :checked="form.radio_geoip_enabled"
                    :key="form.radio_geoip_enabled ? 'geoip-on' : 'geoip-off'"
                    @update:checked="
                        (checked: boolean | 'indeterminate') => {
                            form.radio_geoip_enabled = checked === true;
                        }
                    "
                />
                <div class="space-y-1">
                    <Label
                        for="radio_geoip_enabled"
                        class="cursor-pointer text-sm font-semibold"
                    >
                        {{ $t('radio.settings.geoip_enabled') }}
                    </Label>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.settings.geoip_enabled_desc') }}
                    </p>
                </div>
            </div>

            <!-- MaxMind License Key & Download Action -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="space-y-2 md:col-span-8">
                    <Label for="maxmind-license-key">
                        {{ $t('radio.settings.maxmind_license_key') }}
                    </Label>
                    <Input
                        id="maxmind-license-key"
                        type="password"
                        v-model="form.maxmind_license_key"
                        :placeholder="
                            $t('radio.settings.maxmind_license_key_placeholder')
                        "
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.settings.maxmind_license_key_desc') }}
                    </p>
                    <InputError :message="form.errors.maxmind_license_key" />
                </div>

                <div class="flex flex-col justify-end md:col-span-4">
                    <Button
                        type="button"
                        variant="outline"
                        class="flex w-full items-center justify-center gap-2"
                        :disabled="isDownloading"
                        @click="downloadGeoIpDatabase"
                    >
                        <Loader2
                            v-if="isDownloading"
                            class="size-4 animate-spin"
                        />
                        <Download v-else class="size-4" />
                        {{
                            isDownloading
                                ? $t('radio.settings.geoip_downloading')
                                : $t('radio.settings.geoip_download_btn')
                        }}
                    </Button>
                </div>
            </div>

            <div
                v-if="downloadMessage"
                class="rounded-md bg-emerald-500/10 p-3 text-sm text-emerald-600 dark:text-emerald-400"
            >
                {{ downloadMessage }}
            </div>
            <div
                v-if="downloadError"
                class="rounded-md bg-destructive/10 p-3 text-sm text-destructive"
            >
                {{ downloadError }}
            </div>

            <!-- Test IP Geolocation Diagnostic Tool -->
            <div class="space-y-4 rounded-lg border bg-muted/20 p-4">
                <div class="space-y-1">
                    <h4 class="flex items-center gap-1.5 text-sm font-semibold">
                        <Search class="size-4 text-muted-foreground" />
                        {{ $t('radio.settings.geoip_test_title') }}
                    </h4>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.settings.geoip_test_desc') }}
                    </p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Input
                        type="text"
                        v-model="testIpInput"
                        class="h-9 flex-1 font-mono text-sm"
                        :placeholder="
                            $t('radio.settings.geoip_test_placeholder')
                        "
                        @keydown.enter.prevent="runIpTest"
                    />
                    <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        :disabled="isTesting"
                        @click="runIpTest"
                    >
                        <Loader2
                            v-if="isTesting"
                            class="mr-1.5 size-3.5 animate-spin"
                        />
                        {{
                            isTesting
                                ? $t('radio.settings.geoip_test_testing')
                                : $t('radio.settings.geoip_test_btn')
                        }}
                    </Button>
                </div>

                <!-- Diagnostic Result Table / Chips -->
                <div v-if="testResult" class="mt-3 space-y-2 text-xs">
                    <div
                        v-if="testResult.success && testResult.location"
                        class="grid grid-cols-2 gap-2 rounded border bg-card p-3 sm:grid-cols-4"
                    >
                        <div>
                            <span class="block text-muted-foreground">{{
                                $t('radio.settings.geoip_test_resolved_city')
                            }}</span>
                            <span class="font-medium text-foreground">{{
                                testResult.location.city_name || '-'
                            }}</span>
                        </div>
                        <div>
                            <span class="block text-muted-foreground">{{
                                $t('radio.settings.geoip_test_resolved_region')
                            }}</span>
                            <span class="font-medium text-foreground">{{
                                testResult.location.region_name || '-'
                            }}</span>
                        </div>
                        <div>
                            <span class="block text-muted-foreground">{{
                                $t('radio.settings.geoip_test_resolved_country')
                            }}</span>
                            <span class="font-medium text-foreground">{{
                                testResult.location.country_name ||
                                testResult.location.country_code ||
                                '-'
                            }}</span>
                        </div>
                        <div>
                            <span class="block text-muted-foreground">{{
                                $t('radio.settings.geoip_test_resolved_coords')
                            }}</span>
                            <span class="font-mono text-muted-foreground">
                                {{
                                    testResult.location.latitude &&
                                    testResult.location.longitude
                                        ? `${testResult.location.latitude}, ${testResult.location.longitude}`
                                        : '-'
                                }}
                            </span>
                        </div>
                    </div>
                    <div
                        v-else-if="testResult.error"
                        class="rounded border border-destructive/30 bg-destructive/10 p-2 text-destructive"
                    >
                        {{ testResult.error }}
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
