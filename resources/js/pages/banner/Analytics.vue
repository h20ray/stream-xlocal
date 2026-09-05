<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Award,
    BarChart2,
    BarChart3,
    CheckCircle2,
    Filter,
    Globe,
    MousePointerClick,
    Printer,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { analytics as analyticsRoute } from '@/routes/admin/banner';
import BannerAnalyticsPdfReport from './components/BannerAnalyticsPdfReport.vue';
import type {
    BannerPagePoint,
    BannerStat,
    DayPoint,
    PagePoint,
} from './components/BannerAnalyticsPdfReport.vue';

const props = defineProps<{
    topBanners: BannerStat[];
    dailyTrend: DayPoint[];
    pageBreakdown: PagePoint[];
    bannerPageBreakdown: BannerPagePoint[];
    totalClicks: number;
    selectedBannerId: number | null;
    filters?: {
        timeframe?: string;
    };
}>();

const selectedFilter = ref<string>(
    props.selectedBannerId ? String(props.selectedBannerId) : 'all',
);
const timeframe = ref<string>(props.filters?.timeframe || '30d');

watch(
    () => props.selectedBannerId,
    (val) => {
        selectedFilter.value = val ? String(val) : 'all';
    },
);

function applyBannerFilters() {
    const query: Record<string, any> = {};

    if (selectedFilter.value !== 'all') {
        query.banner_id = selectedFilter.value;
    }

    if (timeframe.value !== '30d') {
        query.timeframe = timeframe.value;
    }

    router.get(analyticsRoute.url(), query, {
        preserveState: true,
        preserveScroll: true,
    });
}

function handleFilterChange(val: any) {
    const bannerIdStr = String(val);
    selectedFilter.value = bannerIdStr;
    applyBannerFilters();
}

function handleTimeframeChange(val: any) {
    if (typeof val === 'string') {
        timeframe.value = val;
        applyBannerFilters();
    }
}

const activeBannerObject = computed(() => {
    if (!props.selectedBannerId) {
        return null;
    }

    return (
        props.topBanners.find((b) => b.id === props.selectedBannerId) || null
    );
});

const activeBannersCount = computed(
    () => props.topBanners.filter((b) => b.is_active).length,
);

const topBanner = computed(() => {
    if (!props.topBanners.length) {
        return null;
    }

    return [...props.topBanners].sort(
        (a, b) => b.click_count - a.click_count,
    )[0];
});

const avgClicksPerBanner = computed(() => {
    if (!props.topBanners.length) {
        return 0;
    }

    return Math.round(props.totalClicks / props.topBanners.length);
});

const reportDate = computed(() => {
    return new Date().toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
});

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
}

function maxClicks(
    items: Array<{ clicks?: number; click_count?: number }>,
): number {
    return Math.max(...items.map((i) => i.clicks ?? i.click_count ?? 0), 1);
}

function clickSharePercentage(clicks: number): string {
    if (!props.totalClicks || props.totalClicks === 0) {
        return '0%';
    }

    return `${Math.round((clicks / props.totalClicks) * 100)}%`;
}

function exportPdfForBanner(bannerId?: number) {
    if (bannerId && bannerId !== props.selectedBannerId) {
        const bannerIdStr = String(bannerId);
        selectedFilter.value = bannerIdStr;
        const query: Record<string, any> = { banner_id: bannerIdStr };

        if (timeframe.value !== '30d') {
            query.timeframe = timeframe.value;
        }

        router.get(analyticsRoute.url(), query, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                window.print();
            },
        });
    } else {
        window.print();
    }
}
</script>

<template>
    <div>
        <Head :title="$t('banner.analytics.page_title')" />

        <!-- Web Application View (Screen only, hidden on print) -->
        <div class="space-y-6 p-6 print:hidden">
            <!-- Header Controls -->
            <AdminPageHeader
                :title="$t('banner.analytics.page_title')"
                :description="$t('banner.analytics.page_description')"
            >
                <template #actions>
                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Filter by Banner Select -->
                        <div class="w-64">
                            <Select
                                :model-value="selectedFilter"
                                @update:model-value="handleFilterChange"
                            >
                                <SelectTrigger class="w-full bg-card">
                                    <Filter
                                        class="mr-2 size-3.5 text-muted-foreground"
                                    />
                                    <SelectValue
                                        :placeholder="
                                            $t('banner.analytics.filter_banner')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent class="max-h-64">
                                    <SelectItem value="all">
                                        {{ $t('banner.analytics.all_banners') }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="b in topBanners"
                                        :key="b.id"
                                        :value="String(b.id)"
                                    >
                                        {{ b.title }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Filter by Timeframe Select -->
                        <div class="w-40">
                            <Select
                                :model-value="timeframe"
                                @update:model-value="handleTimeframeChange"
                            >
                                <SelectTrigger class="w-full bg-card">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="24h">
                                        {{
                                            $t('banner.analytics.timeframe_24h')
                                        }}
                                    </SelectItem>
                                    <SelectItem value="7d">
                                        {{
                                            $t('banner.analytics.timeframe_7d')
                                        }}
                                    </SelectItem>
                                    <SelectItem value="30d">
                                        {{
                                            $t('banner.analytics.timeframe_30d')
                                        }}
                                    </SelectItem>
                                    <SelectItem value="90d">
                                        {{
                                            $t('banner.analytics.timeframe_90d')
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Export PDF Button -->
                        <Button
                            type="button"
                            variant="default"
                            class="shadow-sm"
                            @click="exportPdfForBanner()"
                        >
                            <Printer class="mr-2 size-4" />
                            {{ $t('banner.analytics.export_pdf') }}
                        </Button>
                    </div>
                </template>
            </AdminPageHeader>

            <!-- Filter Active Banner Notice -->
            <div
                v-if="activeBannerObject"
                class="flex items-center justify-between rounded-lg border border-primary/20 bg-primary/5 px-4 py-3 text-sm"
            >
                <div class="flex items-center gap-3">
                    <Badge variant="default">{{
                        $t('banner.analytics.filtered_report')
                    }}</Badge>
                    <span class="font-semibold text-foreground">{{
                        activeBannerObject.title
                    }}</span>
                    <span
                        v-if="activeBannerObject.link_url"
                        class="max-w-xs truncate text-xs text-muted-foreground"
                    >
                        {{ activeBannerObject.link_url }}
                    </span>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-xs text-muted-foreground hover:text-foreground"
                    @click="handleFilterChange('all')"
                >
                    {{ $t('banner.analytics.reset_filter') }}
                </Button>
            </div>

            <!-- KPI Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Total Clicks -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 border-b border-border pb-3"
                    >
                        <CardTitle
                            class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ $t('banner.analytics.total_clicks') }}
                        </CardTitle>
                        <MousePointerClick
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                    </CardHeader>
                    <CardContent class="pt-4">
                        <div class="text-2xl font-bold text-foreground">
                            {{ totalClicks }}
                        </div>
                    </CardContent>
                </Card>

                <!-- Active Banners / Status -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 border-b border-border pb-3"
                    >
                        <CardTitle
                            class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            {{
                                activeBannerObject
                                    ? $t('banner.analytics.campaign_status')
                                    : $t('banner.analytics.active_banners')
                            }}
                        </CardTitle>
                        <CheckCircle2
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                    </CardHeader>
                    <CardContent class="pt-4">
                        <div
                            v-if="activeBannerObject"
                            class="text-2xl font-bold text-foreground"
                        >
                            <Badge
                                :variant="
                                    activeBannerObject.is_active
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{
                                    activeBannerObject.is_active
                                        ? $t('banner.banners.active')
                                        : $t('banner.banners.inactive')
                                }}
                            </Badge>
                        </div>
                        <div v-else class="text-2xl font-bold text-foreground">
                            {{ activeBannersCount }}
                            <span
                                class="text-xs font-normal text-muted-foreground"
                                >/ {{ topBanners.length }}</span
                            >
                        </div>
                    </CardContent>
                </Card>

                <!-- Top Banner / Selected Banner -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 border-b border-border pb-3"
                    >
                        <CardTitle
                            class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            {{
                                activeBannerObject
                                    ? $t('banner.analytics.selected_banner')
                                    : $t('banner.analytics.top_performing')
                            }}
                        </CardTitle>
                        <Award class="size-4 shrink-0 text-muted-foreground" />
                    </CardHeader>
                    <CardContent class="pt-4">
                        <div class="truncate text-lg font-bold text-foreground">
                            {{
                                activeBannerObject
                                    ? activeBannerObject.title
                                    : topBanner?.title || '-'
                            }}
                        </div>
                        <p
                            v-if="!activeBannerObject && topBanner"
                            class="mt-0.5 text-xs text-muted-foreground"
                        >
                            {{ topBanner.click_count }}
                            {{ $t('banner.analytics.clicks') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Avg Clicks per Banner -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 border-b border-border pb-3"
                    >
                        <CardTitle
                            class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ $t('banner.analytics.avg_clicks') }}
                        </CardTitle>
                        <BarChart2
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                    </CardHeader>
                    <CardContent class="pt-4">
                        <div class="text-2xl font-bold text-foreground">
                            {{ avgClicksPerBanner }}
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Empty state -->
            <div
                v-if="totalClicks === 0"
                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-card py-16 text-center shadow-sm"
            >
                <TrendingUp class="size-10 text-muted-foreground/40" />
                <p class="mt-3 text-sm text-muted-foreground">
                    {{ $t('banner.analytics.empty') }}
                </p>
            </div>

            <template v-else>
                <!-- Grid: Daily Trend & Placement Breakdown -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Daily trend chart (2 cols) -->
                    <Card class="border-border bg-card shadow-sm lg:col-span-2">
                        <CardHeader class="border-b border-border">
                            <CardTitle
                                class="flex items-center gap-2 text-lg font-semibold"
                            >
                                <TrendingUp
                                    class="size-4 text-muted-foreground"
                                />
                                {{ $t('banner.analytics.daily_trend') }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="pt-6">
                            <div
                                v-if="dailyTrend.length"
                                class="flex h-48 items-end gap-1.5 pt-4"
                            >
                                <div
                                    v-for="point in dailyTrend"
                                    :key="point.date"
                                    class="group relative flex flex-1 flex-col items-center"
                                >
                                    <div
                                        class="w-full rounded-t bg-primary/80 transition-all group-hover:bg-primary"
                                        :style="{
                                            height: `${(point.clicks / maxClicks(dailyTrend)) * 100}%`,
                                            minHeight: '4px',
                                        }"
                                    />
                                    <!-- Hover Tooltip -->
                                    <div
                                        class="absolute bottom-full mb-1.5 hidden rounded-md bg-popover px-2 py-1 text-xs font-semibold text-popover-foreground shadow-md group-hover:block"
                                    >
                                        {{ point.clicks }}
                                        {{ $t('banner.analytics.clicks') }}
                                    </div>
                                    <span
                                        class="mt-2 shrink-0 rotate-45 text-[9px] text-muted-foreground"
                                    >
                                        {{ formatDate(point.date) }}
                                    </span>
                                </div>
                            </div>
                            <p v-else class="text-sm text-muted-foreground">
                                {{ $t('banner.analytics.empty') }}
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Page Placement Breakdown (1 col) -->
                    <Card class="border-border bg-card shadow-sm">
                        <CardHeader class="border-b border-border">
                            <CardTitle
                                class="flex items-center gap-2 text-lg font-semibold"
                            >
                                <Globe class="size-4 text-muted-foreground" />
                                {{ $t('banner.analytics.page_breakdown') }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4 pt-6">
                            <div
                                v-for="pb in pageBreakdown"
                                :key="pb.page"
                                class="space-y-1.5"
                            >
                                <div
                                    class="flex items-center justify-between text-sm"
                                >
                                    <span
                                        class="font-medium text-foreground capitalize"
                                    >
                                        {{
                                            $t(
                                                `banner.banners.placement_${pb.page}`,
                                            )
                                        }}
                                    </span>
                                    <span
                                        class="font-semibold text-foreground tabular-nums"
                                    >
                                        {{ pb.clicks }}
                                        <span
                                            class="text-xs font-normal text-muted-foreground"
                                            >({{
                                                clickSharePercentage(pb.clicks)
                                            }})</span
                                        >
                                    </span>
                                </div>
                                <div
                                    class="h-2.5 overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        class="h-full rounded-full bg-primary transition-all"
                                        :style="{
                                            width: clickSharePercentage(
                                                pb.clicks,
                                            ),
                                        }"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Detailed Banners Performance Table Card -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader
                        class="flex flex-row items-center justify-between border-b border-border"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-lg font-semibold"
                        >
                            <BarChart3 class="size-4 text-muted-foreground" />
                            {{ $t('banner.analytics.banner_breakdown') }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead
                                    class="border-b border-border bg-muted/40 text-xs text-muted-foreground uppercase"
                                >
                                    <tr>
                                        <th class="px-6 py-3.5 font-semibold">
                                            {{ $t('banner.analytics.banner') }}
                                        </th>
                                        <th class="px-6 py-3.5 font-semibold">
                                            {{ $t('banner.banners.status') }}
                                        </th>
                                        <th
                                            class="px-6 py-3.5 text-right font-semibold"
                                        >
                                            {{ $t('banner.analytics.clicks') }}
                                        </th>
                                        <th
                                            class="px-6 py-3.5 text-right font-semibold"
                                        >
                                            {{
                                                $t(
                                                    'banner.analytics.click_share',
                                                )
                                            }}
                                        </th>
                                        <th
                                            class="px-6 py-3.5 text-right font-semibold"
                                        >
                                            {{ $t('banner.banners.actions') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    <tr
                                        v-for="banner in topBanners"
                                        :key="banner.id"
                                        class="transition-colors hover:bg-muted/20"
                                        :class="{
                                            'bg-primary/5':
                                                banner.id === selectedBannerId,
                                        }"
                                    >
                                        <!-- Title & URL -->
                                        <td class="px-6 py-4">
                                            <div
                                                class="flex items-center gap-3"
                                            >
                                                <div
                                                    v-if="banner.image_url"
                                                    class="relative h-9 w-24 shrink-0 overflow-hidden rounded border bg-muted"
                                                >
                                                    <img
                                                        :src="banner.image_url"
                                                        :alt="banner.title"
                                                        class="size-full object-cover"
                                                    />
                                                </div>
                                                <div>
                                                    <p
                                                        class="font-semibold text-foreground"
                                                    >
                                                        {{ banner.title }}
                                                    </p>
                                                    <p
                                                        v-if="banner.link_url"
                                                        class="max-w-xs truncate text-xs text-muted-foreground"
                                                    >
                                                        {{ banner.link_url }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- Status -->
                                        <td class="px-6 py-4">
                                            <Badge
                                                :variant="
                                                    banner.is_active
                                                        ? 'default'
                                                        : 'secondary'
                                                "
                                            >
                                                {{
                                                    banner.is_active
                                                        ? $t(
                                                              'banner.banners.active',
                                                          )
                                                        : $t(
                                                              'banner.banners.inactive',
                                                          )
                                                }}
                                            </Badge>
                                        </td>
                                        <!-- Clicks -->
                                        <td
                                            class="px-6 py-4 text-right font-semibold text-foreground tabular-nums"
                                        >
                                            {{ banner.click_count }}
                                        </td>
                                        <!-- Click Share Progress -->
                                        <td class="px-6 py-4 text-right">
                                            <div
                                                class="flex items-center justify-end gap-3"
                                            >
                                                <div
                                                    class="hidden h-2 w-24 overflow-hidden rounded-full bg-muted sm:block"
                                                >
                                                    <div
                                                        class="h-full rounded-full bg-primary"
                                                        :style="{
                                                            width: clickSharePercentage(
                                                                banner.click_count,
                                                            ),
                                                        }"
                                                    />
                                                </div>
                                                <span
                                                    class="w-10 font-medium text-muted-foreground tabular-nums"
                                                >
                                                    {{
                                                        clickSharePercentage(
                                                            banner.click_count,
                                                        )
                                                    }}
                                                </span>
                                            </div>
                                        </td>
                                        <!-- Actions (Print PDF per banner) -->
                                        <td class="px-6 py-4 text-right">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                class="gap-1.5 text-xs"
                                                @click="
                                                    exportPdfForBanner(
                                                        banner.id,
                                                    )
                                                "
                                            >
                                                <Printer
                                                    class="size-3.5 text-muted-foreground"
                                                />
                                                {{
                                                    $t(
                                                        'banner.analytics.export_pdf_button',
                                                    )
                                                }}
                                            </Button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </template>
        </div>

        <!-- Modular Black & White PDF Document Subcomponent (Print only) -->
        <BannerAnalyticsPdfReport
            :top-banners="topBanners"
            :daily-trend="dailyTrend"
            :page-breakdown="pageBreakdown"
            :banner-page-breakdown="bannerPageBreakdown"
            :total-clicks="totalClicks"
            :selected-banner-id="selectedBannerId"
            :report-date="reportDate"
        />
    </div>
</template>
