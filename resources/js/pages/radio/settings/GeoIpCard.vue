<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    Download,
    Globe,
    Loader2,
    MapPin,
    RefreshCw,
} from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    download as geoipDownload,
    status as geoipStatus,
    test as geoipTest,
} from '@/routes/admin/radio/geoip';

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
        time_zone?: string | null;
        source?: string;
    } | null;
    error?: string | null;
}

const { t } = useI18n();

const props = defineProps<{
    form: any;
    geoipDatabase?: GeoIpDatabaseInfo;
}>();

const currentDbInfo = ref<GeoIpDatabaseInfo | undefined>(props.geoipDatabase);
const isDownloading = ref(false);
const downloadMessage = ref<string | null>(null);
const downloadInfo = ref<string | null>(null);
const downloadError = ref<string | null>(null);

const testIpInput = ref('');
const isTesting = ref(false);
const testResult = ref<GeoIpTestResult | null>(null);

let statusPollTimer: ReturnType<typeof setTimeout> | null = null;
let pollAttempts = 0;
let isMounted = false;
const MAX_POLL_ATTEMPTS = 30;
const POLL_INTERVAL_MS = 2500;

// Keep local database state in sync if the parent re-renders with fresh info
// (e.g. after saving settings and being re-served a new GeoLite2 database).
watch(
    () => props.geoipDatabase,
    (db) => {
        if (db) {
            currentDbInfo.value = db;
        }
    },
);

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

function stopStatusPolling() {
    if (statusPollTimer) {
        clearTimeout(statusPollTimer);
        statusPollTimer = null;
    }
}

function scheduleNextStatusPoll(pollTick: () => void) {
    if (!isMounted || pollAttempts >= MAX_POLL_ATTEMPTS) {
        return;
    }

    statusPollTimer = setTimeout(pollTick, POLL_INTERVAL_MS);
}

async function downloadGeoIpDatabase() {
    if (isDownloading.value) {
        return;
    }

    isDownloading.value = true;
    downloadMessage.value = null;
    downloadInfo.value = null;
    downloadError.value = null;

    try {
        const response = await fetch(geoipDownload.url(), {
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

        // 409 means a download is already running (e.g. started in another tab).
        if (response.status === 409) {
            downloadInfo.value = t('radio.settings.geoip_download_in_progress');
            isDownloading.value = false;

            return;
        }

        if (response.ok && data.success) {
            downloadInfo.value = t('radio.settings.geoip_download_queued');

            if (data.database) {
                currentDbInfo.value = data.database;
            }

            await pollDownloadStatus();
        } else {
            downloadError.value =
                data.message ||
                data.output ||
                t('radio.settings.geoip_download_error');
            isDownloading.value = false;
        }
    } catch (e: unknown) {
        downloadError.value = errorMessage(
            e,
            t('radio.settings.geoip_download_error'),
        );
        isDownloading.value = false;
    }
}

function pollDownloadStatus(): Promise<void> {
    pollAttempts = 0;

    return new Promise((resolve) => {
        let settled = false;

        const finish = () => {
            if (settled) {
                return;
            }

            settled = true;
            stopStatusPolling();
            resolve();
        };

        const pollTick = async () => {
            pollAttempts++;

            try {
                const response = await fetch(geoipStatus.url(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    credentials: 'same-origin',
                });

                const data = (await response.json()) as StatusResponse;

                // Guard against resolving after the component unmounted.
                if (!isMounted) {
                    finish();

                    return;
                }

                if (data.downloading === false) {
                    isDownloading.value = false;
                    downloadInfo.value = null;

                    if (data.database?.exists) {
                        downloadMessage.value = t(
                            'radio.settings.geoip_download_success',
                        );
                        currentDbInfo.value = data.database;
                    }

                    finish();

                    return;
                }

                if (pollAttempts >= MAX_POLL_ATTEMPTS) {
                    isDownloading.value = false;
                    downloadInfo.value = null;
                    downloadMessage.value = t(
                        'radio.settings.geoip_download_timeout',
                    );
                    finish();

                    return;
                }
            } catch (e: unknown) {
                if (isMounted) {
                    isDownloading.value = false;
                    downloadInfo.value = null;
                    downloadError.value = errorMessage(
                        e,
                        t('radio.settings.geoip_download_error'),
                    );
                }

                finish();

                return;
            }

            // Still downloading and under the attempt cap -> poll again.
            scheduleNextStatusPoll(pollTick);
        };

        scheduleNextStatusPoll(pollTick);
    });
}

onMounted(() => {
    isMounted = true;
});

onBeforeUnmount(() => {
    isMounted = false;
    stopStatusPolling();
});

async function runIpTest() {
    if (isTesting.value) {
        return;
    }

    isTesting.value = true;
    testResult.value = null;

    try {
        const response = await fetch(geoipTest.url(), {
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
            error: errorMessage(e, t('radio.settings.geoip_test_empty')),
        };
    } finally {
        isTesting.value = false;
    }
}

function formatLocationName(
    location: NonNullable<GeoIpTestResult['location']>,
): string {
    const parts = [
        location.city_name,
        location.region_name,
        location.country_name || location.country_code,
    ].filter(Boolean);

    return parts.length > 0
        ? parts.join(', ')
        : t('radio.settings.geoip_test_resolved_location');
}

function getTestErrorMessage(res: GeoIpTestResult): string {
    if (!res.is_public) {
        return t('radio.settings.geoip_test_private');
    }

    if (
        res.error &&
        (res.error.includes('not installed') ||
            res.error.includes('not available'))
    ) {
        return t('radio.settings.geoip_test_not_installed');
    }

    return res.error || t('radio.settings.geoip_test_empty');
}
</script>

<template>
    <Card class="border-border bg-card lg:col-span-2">
        <CardHeader>
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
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
                    :variant="currentDbInfo?.exists ? 'default' : 'secondary'"
                    class="flex w-fit items-center gap-1.5"
                    :class="{
                        'bg-emerald-600 text-white hover:bg-emerald-600 dark:bg-emerald-600':
                            currentDbInfo?.exists && !isDownloading,
                    }"
                >
                    <Loader2
                        v-if="isDownloading"
                        class="size-3.5 animate-spin text-primary"
                    />
                    <CheckCircle2
                        v-else-if="currentDbInfo?.exists"
                        class="size-3.5"
                    />
                    <AlertCircle
                        v-else
                        class="size-3.5 text-muted-foreground"
                    />
                    {{
                        isDownloading
                            ? $t('radio.settings.geoip_status_downloading')
                            : currentDbInfo?.exists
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
                class="flex items-start gap-3 rounded-lg border p-4 transition-colors hover:bg-muted/10"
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
                        :variant="currentDbInfo?.exists ? 'outline' : 'default'"
                        class="flex w-full items-center justify-center gap-2"
                        :disabled="isDownloading"
                        @click="downloadGeoIpDatabase"
                    >
                        <Loader2
                            v-if="isDownloading"
                            class="size-4 animate-spin"
                        />
                        <RefreshCw
                            v-else-if="currentDbInfo?.exists"
                            class="size-4"
                        />
                        <Download v-else class="size-4" />
                        {{
                            isDownloading
                                ? $t('radio.settings.geoip_downloading')
                                : currentDbInfo?.exists
                                  ? $t('radio.settings.geoip_update_btn')
                                  : $t('radio.settings.geoip_download_btn')
                        }}
                    </Button>
                </div>
            </div>

            <!-- Notification / Status Banner -->
            <div
                v-if="downloadMessage"
                class="flex items-start gap-2.5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3.5 text-sm text-emerald-600 dark:text-emerald-400"
            >
                <CheckCircle2 class="mt-0.5 size-4 shrink-0" />
                <span>{{ downloadMessage }}</span>
            </div>
            <div
                v-if="downloadInfo"
                class="flex items-start gap-2.5 rounded-lg border border-primary/20 bg-primary/10 p-3.5 text-sm text-primary"
            >
                <Loader2 class="mt-0.5 size-4 shrink-0 animate-spin" />
                <span>{{ downloadInfo }}</span>
            </div>
            <div
                v-if="downloadError"
                class="flex items-start gap-2.5 rounded-lg border border-destructive/20 bg-destructive/10 p-3.5 text-sm text-destructive"
            >
                <AlertCircle class="mt-0.5 size-4 shrink-0" />
                <span>{{ downloadError }}</span>
            </div>

            <!-- Test Location Detection Tool -->
            <div class="space-y-4 rounded-lg border bg-muted/15 p-4">
                <div class="space-y-1">
                    <h4 class="flex items-center gap-1.5 text-sm font-semibold">
                        <MapPin class="size-4 text-primary" />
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

                <!-- Test Result Presentation -->
                <div v-if="testResult" class="space-y-2">
                    <div
                        v-if="testResult.success && testResult.location"
                        class="space-y-2 rounded-lg border bg-card p-3.5 text-sm shadow-xs"
                    >
                        <div
                            class="flex items-center gap-2 font-medium text-foreground"
                        >
                            <MapPin class="size-4 shrink-0 text-primary" />
                            <span>{{
                                formatLocationName(testResult.location)
                            }}</span>
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span v-if="testResult.ip">
                                {{ $t('radio.settings.geoip_test_ip_label') }}:
                                <strong class="font-mono text-foreground">{{
                                    testResult.ip
                                }}</strong>
                            </span>
                            <span v-if="testResult.location.time_zone">
                                {{ $t('radio.settings.geoip_test_timezone') }}:
                                <strong class="text-foreground">{{
                                    testResult.location.time_zone
                                }}</strong>
                            </span>
                            <span v-if="testResult.location.source">
                                {{ $t('radio.settings.geoip_test_source') }}:
                                <strong class="text-foreground capitalize">{{
                                    testResult.location.source
                                }}</strong>
                            </span>
                        </div>
                    </div>
                    <div
                        v-else
                        class="flex items-center gap-2 rounded-lg border border-muted bg-muted/40 p-3 text-xs text-muted-foreground"
                    >
                        <AlertCircle
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <span>{{ getTestErrorMessage(testResult) }}</span>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
