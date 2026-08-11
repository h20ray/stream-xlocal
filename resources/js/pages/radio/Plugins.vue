<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BarChart3,
    CheckCircle2,
    Clock,
    Music,
    Radio,
    RefreshCw,
    Sliders,
    Sparkles,
    TrendingUp,
    Zap,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import StationTagInput from '@/pages/radio/plugins/components/StationTagInput.vue';
import HarvesterReportModal from '@/pages/radio/plugins/HarvesterReportModal.vue';

interface ScopeStation {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
}

interface AutoProbeProps {
    enabled: boolean;
    interval: string;
    scope_ids: number[];
    scope_stations: ScopeStation[];
    last_run_at?: string | null;
    cron_status?: 'healthy' | 'warning' | 'never';
}

const page = usePage();

const toggling = ref(false);
const probing = ref(false);
const savingSettings = ref(false);
const showReportModal = ref(false);

const autoProbeData = computed(() => {
    return (
        (page.props.autoProbeSettings as AutoProbeProps) || {
            enabled: true,
            interval: '2m',
            scope_ids: [],
            scope_stations: [],
            last_run_at: null,
            cron_status: 'never',
        }
    );
});

const isLyricsEnabled = computed({
    get() {
        return !!(
            page.props.siteSettings as { lyrics_plugin_enabled?: boolean }
        )?.lyrics_plugin_enabled;
    },
    set(value: boolean) {
        togglePlugin('lyrics', value);
    },
});

const isTopChartEnabled = computed({
    get() {
        return !!(page.props.siteSettings as { top_chart_enabled?: boolean })
            ?.top_chart_enabled;
    },
    set(value: boolean) {
        togglePlugin('top_chart', value);
    },
});

const isAutoProbeEnabled = computed({
    get() {
        return autoProbeData.value.enabled;
    },
    set(value: boolean) {
        togglePlugin('auto_probe', value);
    },
});

const isRewardEnabled = computed({
    get() {
        return (
            (page.props.siteSettings as { reward_plugin_enabled?: boolean })
                ?.reward_plugin_enabled ?? true
        );
    },
    set(value: boolean) {
        togglePlugin('reward', value);
    },
});

const selectedInterval = ref(autoProbeData.value.interval);
const scopeIds = ref<number[]>(autoProbeData.value.scope_ids);
const scopeStations = ref<ScopeStation[]>(autoProbeData.value.scope_stations);

watch(
    () => autoProbeData.value,
    (newData) => {
        selectedInterval.value = newData.interval;
        scopeIds.value = newData.scope_ids;
        scopeStations.value = newData.scope_stations;
    },
);

function togglePlugin(
    plugin: 'lyrics' | 'top_chart' | 'auto_probe' | 'reward',
    checked: boolean,
): void {
    toggling.value = true;

    router.post(
        '/admin/radio/plugins/toggle',
        {
            plugin,
            enabled: checked,
        },
        {
            preserveState: true,
            preserveUrl: true,
            onError: (errors) => {
                console.error('[Plugins] Error toggling plugin:', errors);
            },
            onFinish: () => {
                toggling.value = false;
            },
        },
    );
}

function onIntervalChange(value: unknown): void {
    if (typeof value !== 'string') {
        return;
    }

    selectedInterval.value = value;
    saveAutoProbeSettings();
}

function saveAutoProbeSettings(): void {
    savingSettings.value = true;
    router.post(
        '/admin/radio/plugins/auto-harvester/settings',
        {
            interval: selectedInterval.value,
            scope_ids: scopeIds.value,
        },
        {
            preserveState: true,
            preserveUrl: true,
            onError: (errors) => {
                console.error(
                    '[Plugins] Error saving harvester settings:',
                    errors,
                );
            },
            onFinish: () => {
                savingSettings.value = false;
            },
        },
    );
}

function triggerManualProbe(): void {
    probing.value = true;
    router.post(
        '/admin/radio/plugins/auto-harvester/trigger',
        {},
        {
            preserveState: true,
            preserveUrl: true,
            onError: (errors) => {
                console.error('[Plugins] Error triggering harvest:', errors);
            },
            onFinish: () => {
                probing.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="$t('radio.plugins.page_title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.plugins.page_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('radio.plugins.page_subtitle') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <!-- Station Metadata Harvester Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                        <CardHeader
                            class="flex flex-row items-start justify-between space-y-0 pb-3"
                        >
                            <div class="space-y-1">
                                <CardTitle
                                    class="flex items-center gap-2.5 text-lg font-semibold"
                                >
                                    <div
                                        class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                    >
                                        <Radio class="size-5" />
                                    </div>
                                    {{ $t('radio.plugins.auto_probe.title') }}
                                </CardTitle>
                            </div>
                            <Checkbox
                                :key="
                                    isAutoProbeEnabled ? 'enabled' : 'disabled'
                                "
                                v-model:checked="isAutoProbeEnabled"
                                :disabled="toggling"
                                class="size-5"
                            />
                        </CardHeader>
                        <CardContent class="space-y-4 pb-6">
                            <p
                                class="text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ $t('radio.plugins.auto_probe.desc') }}
                            </p>

                            <!-- Cron Scheduler Server Health Indicator -->
                            <div
                                v-if="isAutoProbeEnabled"
                                class="flex items-center gap-2 pt-1 text-[11px]"
                            >
                                <span class="font-medium text-muted-foreground">
                                    {{
                                        $t(
                                            'radio.plugins.auto_probe.cron_status',
                                        )
                                    }}:
                                </span>
                                <Badge
                                    v-if="
                                        autoProbeData.cron_status === 'healthy'
                                    "
                                    variant="outline"
                                    class="gap-1 border-emerald-500/30 bg-emerald-500/10 text-[10px] text-emerald-500"
                                >
                                    <CheckCircle2 class="size-3" />
                                    {{
                                        $t(
                                            'radio.plugins.auto_probe.cron_healthy',
                                            {
                                                time: autoProbeData.last_run_at
                                                    ? new Date(
                                                          autoProbeData.last_run_at,
                                                      ).toLocaleTimeString()
                                                    : 'Recent',
                                            },
                                        )
                                    }}
                                </Badge>
                                <Badge
                                    v-else-if="
                                        autoProbeData.cron_status === 'warning'
                                    "
                                    variant="outline"
                                    class="gap-1 border-amber-500/30 bg-amber-500/10 text-[10px] text-amber-500"
                                >
                                    <AlertTriangle class="size-3" />
                                    {{
                                        $t(
                                            'radio.plugins.auto_probe.cron_warning',
                                        )
                                    }}
                                </Badge>
                                <Badge
                                    v-else
                                    variant="outline"
                                    class="gap-1 border-muted bg-muted/20 text-[10px] text-muted-foreground"
                                >
                                    <Clock class="size-3" />
                                    {{
                                        $t(
                                            'radio.plugins.auto_probe.cron_never',
                                        )
                                    }}
                                </Badge>
                            </div>

                            <div
                                v-if="isAutoProbeEnabled"
                                class="grid grid-cols-1 gap-3 pt-1 sm:grid-cols-2"
                            >
                                <div class="space-y-1.5">
                                    <label
                                        class="text-[11px] font-medium text-foreground"
                                    >
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.interval_label',
                                            )
                                        }}
                                    </label>
                                    <Select
                                        :model-value="selectedInterval"
                                        @update:model-value="onIntervalChange"
                                    >
                                        <SelectTrigger class="w-full text-xs">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="1m">
                                                {{
                                                    $t(
                                                        'radio.plugins.auto_probe.interval_1m',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="2m">
                                                {{
                                                    $t(
                                                        'radio.plugins.auto_probe.interval_2m',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="5m">
                                                {{
                                                    $t(
                                                        'radio.plugins.auto_probe.interval_5m',
                                                    )
                                                }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="space-y-1.5 sm:col-span-2">
                                    <label
                                        class="text-[11px] font-medium text-foreground"
                                    >
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.scope_label',
                                            )
                                        }}
                                    </label>
                                    <StationTagInput
                                        v-model="scopeIds"
                                        :stations="scopeStations"
                                        :disabled="savingSettings"
                                        @update:model-value="
                                            saveAutoProbeSettings
                                        "
                                    />
                                    <p
                                        v-if="scopeIds.length === 0"
                                        class="text-[10px] leading-relaxed text-amber-500"
                                    >
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.scope_empty',
                                            )
                                        }}
                                    </p>
                                    <p
                                        v-else
                                        class="text-[10px] leading-relaxed text-muted-foreground"
                                    >
                                        {{
                                            $t(
                                                'radio.plugins.auto_probe.scope_hint',
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </div>
                    <CardContent
                        class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                    >
                        <span
                            class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            {{ $t('radio.plugins.status') }}:
                            <span
                                :class="
                                    isAutoProbeEnabled
                                        ? 'text-emerald-500'
                                        : 'text-muted-foreground'
                                "
                                >{{
                                    isAutoProbeEnabled
                                        ? $t('radio.plugins.active')
                                        : $t('radio.plugins.inactive')
                                }}</span
                            >
                        </span>

                        <div class="flex items-center gap-2">
                            <Button
                                v-if="isAutoProbeEnabled"
                                size="sm"
                                variant="outline"
                                class="h-7 gap-1.5 text-xs"
                                @click="showReportModal = true"
                            >
                                <BarChart3 class="size-3" />
                                {{ $t('radio.plugins.auto_probe.view_report') }}
                            </Button>

                            <Button
                                v-if="isAutoProbeEnabled"
                                size="sm"
                                variant="secondary"
                                class="h-7 gap-1.5 text-xs"
                                :disabled="probing"
                                @click="triggerManualProbe"
                            >
                                <RefreshCw
                                    class="size-3"
                                    :class="probing ? 'animate-spin' : ''"
                                />
                                {{
                                    probing
                                        ? $t(
                                              'radio.plugins.auto_probe.harvesting',
                                          )
                                        : $t(
                                              'radio.plugins.auto_probe.harvest_now',
                                          )
                                }}
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <!-- xLocal Rewards Plugin Card -->
                <Card
                    class="flex flex-col justify-between border-border bg-card shadow-xs"
                >
                    <div>
                        <CardHeader
                            class="flex flex-row items-start justify-between space-y-0 pb-3"
                        >
                            <div class="space-y-1">
                                <CardTitle
                                    class="flex items-center gap-2.5 text-lg font-semibold"
                                >
                                    <div
                                        class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                    >
                                        <Zap class="size-5 text-amber-500" />
                                    </div>
                                    {{ $t('rewards.admin.settings_title') }}
                                </CardTitle>
                            </div>
                            <Checkbox
                                :key="isRewardEnabled ? 'enabled' : 'disabled'"
                                :checked="isRewardEnabled"
                                :disabled="toggling"
                                @update:checked="
                                    (val) => (isRewardEnabled = Boolean(val))
                                "
                            />
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <p
                                class="text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ $t('rewards.admin.settings_desc') }}
                            </p>
                        </CardContent>
                    </div>

                    <CardContent
                        class="flex items-center justify-between border-t border-border/60 pt-3 pb-3"
                    >
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ $t('radio.plugins.status') }}:
                            <span
                                :class="
                                    isRewardEnabled
                                        ? 'text-emerald-500'
                                        : 'text-muted-foreground'
                                "
                                >{{
                                    isRewardEnabled
                                        ? $t('radio.plugins.active')
                                        : $t('radio.plugins.inactive')
                                }}</span
                            >
                        </span>

                        <div class="flex items-center gap-2">
                            <Button
                                v-if="isRewardEnabled"
                                as-child
                                size="sm"
                                variant="outline"
                                class="h-7 gap-1.5 text-xs"
                            >
                                <Link href="/admin/reward/settings">
                                    <Sliders class="size-3" />
                                    {{ $t('rewards.admin.settings_title') }}
                                </Link>
                            </Button>
                </Card>

                <!-- Lyrics Plugin Card -->
                <Card
                    class="flex flex-col justify-between border-border bg-card shadow-xs"
                >
                    <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <Music class="size-5" />
                                </div>
                                {{ $t('radio.plugins.lyrics.title') }}
                            </CardTitle>
                        </div>
                        <Checkbox
                            :key="isLyricsEnabled ? 'enabled' : 'disabled'"
                            v-model:checked="isLyricsEnabled"
                            :disabled="toggling"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent class="pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.lyrics.desc') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.plugins.status') }}:
                        <span
                            :class="
                                isLyricsEnabled
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                isLyricsEnabled
                                    ? $t('radio.plugins.active')
                                    : $t('radio.plugins.inactive')
                            }}</span
                        >
                    </span>
                    <Button
                        v-if="isLyricsEnabled"
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/admin/radio/plugins/lyrics">
                            <Sliders class="size-3" />
                            {{ $t('radio.plugins.lyrics.manage') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Dynamic Sanitization Engine Plugin Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <Sparkles class="size-5" />
                                </div>
                                {{
                                    $t(
                                        'radio.plugins.sanitization.manager_title',
                                    )
                                }}
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent class="pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.sanitization.desc') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-emerald-500 uppercase"
                    >
                        Status: {{ $t('radio.plugins.active') }}
                    </span>
                    <Button
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/admin/radio/plugins/sanitization">
                            <Sliders class="size-3" />
                            {{ $t('radio.plugins.sanitization.manage') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Top Chart Plugin Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <TrendingUp class="size-5" />
                                </div>
                                {{ $t('radio.plugins.top_chart.title') }}
                            </CardTitle>
                        </div>
                        <Checkbox
                            :key="isTopChartEnabled ? 'enabled' : 'disabled'"
                            v-model:checked="isTopChartEnabled"
                            :disabled="toggling"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent class="space-y-2 pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.top_chart.desc') }}
                        </p>
                        <p class="text-[11px] leading-relaxed text-amber-500">
                            {{ $t('radio.plugins.top_chart.analytics_hint') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.plugins.status') }}:
                        <span
                            :class="
                                isTopChartEnabled
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                isTopChartEnabled
                                    ? $t('radio.plugins.active')
                                    : $t('radio.plugins.inactive')
                            }}</span
                        >
                    </span>
                    <Button
                        v-if="isTopChartEnabled"
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/top-chart">
                            <TrendingUp class="size-3" />
                            {{ $t('radio.plugins.top_chart.view') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    </div>

    <HarvesterReportModal
        :is-open="showReportModal"
        @close="showReportModal = false"
    />
</template>
