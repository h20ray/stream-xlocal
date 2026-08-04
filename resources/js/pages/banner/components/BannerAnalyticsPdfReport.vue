<script setup lang="ts">
import { computed } from 'vue';

export interface BannerStat {
    id: number;
    title: string;
    image_url: string | null;
    link_url: string | null;
    placement: string[];
    starts_at: string | null;
    ends_at: string | null;
    click_count: number;
    is_active: boolean;
}

export interface DayPoint {
    date: string;
    clicks: number;
}

export interface PagePoint {
    page: string;
    clicks: number;
}

export interface BannerPagePoint {
    banner_id: number;
    banner_title: string;
    page: string;
    clicks: number;
}

const props = defineProps<{
    topBanners: BannerStat[];
    dailyTrend: DayPoint[];
    pageBreakdown: PagePoint[];
    bannerPageBreakdown: BannerPagePoint[];
    totalClicks: number;
    selectedBannerId: number | null;
    reportDate: string;
}>();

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

function clickSharePercentage(clicks: number): string {
    if (!props.totalClicks || props.totalClicks === 0) {
        return '0%';
    }

    return `${Math.round((clicks / props.totalClicks) * 100)}%`;
}

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
}
</script>

<template>
    <div
        id="printable-pdf-document"
        class="hidden bg-white p-8 font-sans text-black print:block"
    >
        <!-- Monochrome Document Header -->
        <div
            class="mb-6 flex items-start justify-between border-b-2 border-black pb-5"
        >
            <div>
                <div class="flex items-center gap-3">
                    <span
                        class="text-2xl font-black tracking-widest text-black uppercase"
                        >STREAM XLOCAL</span
                    >
                    <span
                        class="border border-black px-2 py-0.5 text-[9px] font-bold tracking-widest text-black uppercase"
                    >
                        OFFICIAL CAMPAIGN AUDIT
                    </span>
                </div>
                <h1 class="mt-2 text-xl font-bold text-black">
                    {{
                        activeBannerObject
                            ? `Campaign Report: ${activeBannerObject.title}`
                            : 'Global Banner Analytics Report'
                    }}
                </h1>
                <p class="mt-0.5 text-xs text-black/70">
                    Generated on {{ reportDate }}
                </p>
            </div>
            <div class="space-y-1 text-right text-xs text-black/80">
                <p class="font-bold tracking-wider text-black uppercase">
                    Ad Engine Analytics
                </p>
                <p>
                    Scope:
                    {{ activeBannerObject ? 'Single Banner' : 'All Banners' }}
                </p>
                <p class="font-mono text-black/60">
                    ID: REP-{{ Date.now().toString().slice(-8) }}
                </p>
            </div>
        </div>

        <!-- Single Banner Filter Metadata Box -->
        <div
            v-if="activeBannerObject"
            class="mb-6 rounded-none border border-black bg-white p-4 text-xs"
        >
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <span
                        class="block text-[9px] font-semibold tracking-wider text-black/60 uppercase"
                        >Campaign Title</span
                    >
                    <span class="font-bold text-black">{{
                        activeBannerObject.title
                    }}</span>
                </div>
                <div>
                    <span
                        class="block text-[9px] font-semibold tracking-wider text-black/60 uppercase"
                        >Target Destination</span
                    >
                    <span
                        class="block truncate font-mono font-bold text-black"
                        >{{ activeBannerObject.link_url || 'None' }}</span
                    >
                </div>
                <div>
                    <span
                        class="block text-[9px] font-semibold tracking-wider text-black/60 uppercase"
                        >Placements & Status</span
                    >
                    <span class="font-bold text-black capitalize"
                        >{{ activeBannerObject.placement.join(', ') }} •
                        {{
                            activeBannerObject.is_active ? 'ACTIVE' : 'INACTIVE'
                        }}</span
                    >
                </div>
            </div>
        </div>

        <!-- Monochrome Executive KPI Grid (4 Columns) -->
        <div class="mb-6 grid grid-cols-4 gap-4">
            <div class="border border-black bg-white p-4">
                <p
                    class="text-[9px] font-extrabold tracking-wider text-black/70 uppercase"
                >
                    Total Campaign Clicks
                </p>
                <p class="mt-1 text-3xl font-black text-black">
                    {{ totalClicks }}
                </p>
                <p class="mt-1 text-[9px] text-black/50 uppercase">
                    Verified Clicks
                </p>
            </div>
            <div class="border border-black bg-white p-4">
                <p
                    class="text-[9px] font-extrabold tracking-wider text-black/70 uppercase"
                >
                    Active Banners
                </p>
                <p class="mt-1 text-3xl font-black text-black">
                    {{ activeBannersCount }}
                    <span class="text-xs font-normal text-black/50"
                        >/ {{ topBanners.length }}</span
                    >
                </p>
                <p class="mt-1 text-[9px] text-black/50 uppercase">
                    Live Units
                </p>
            </div>
            <div class="border border-black bg-white p-4">
                <p
                    class="text-[9px] font-extrabold tracking-wider text-black/70 uppercase"
                >
                    Top Banner
                </p>
                <p class="mt-1 truncate text-base font-bold text-black">
                    {{ topBanner?.title || '-' }}
                </p>
                <p v-if="topBanner" class="text-[9px] text-black/60">
                    {{ topBanner.click_count }} Clicks
                </p>
            </div>
            <div class="border border-black bg-white p-4">
                <p
                    class="text-[9px] font-extrabold tracking-wider text-black/70 uppercase"
                >
                    Avg Clicks / Banner
                </p>
                <p class="mt-1 text-3xl font-black text-black">
                    {{ avgClicksPerBanner }}
                </p>
                <p class="mt-1 text-[9px] text-black/50 uppercase">Average</p>
            </div>
        </div>

        <!-- Monochrome Page Placement Breakdown Section -->
        <div class="mb-6 border border-black bg-white p-4">
            <h3
                class="mb-3 border-b border-black pb-2 text-xs font-extrabold tracking-wider text-black uppercase"
            >
                Page Placement Distribution
            </h3>
            <div class="grid grid-cols-2 gap-6">
                <div
                    v-for="pb in pageBreakdown"
                    :key="pb.page"
                    class="space-y-1"
                >
                    <div
                        class="flex justify-between text-xs font-bold text-black"
                    >
                        <span class="capitalize">{{ pb.page }} Placement</span>
                        <span class="font-mono"
                            >{{ pb.clicks }} Clicks ({{
                                clickSharePercentage(pb.clicks)
                            }})</span
                        >
                    </div>
                    <div
                        class="h-3 w-full overflow-hidden rounded-none border border-black bg-slate-100"
                    >
                        <div
                            class="h-full bg-black"
                            :style="{ width: clickSharePercentage(pb.clicks) }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- 30-Day Click Trend Summary Table (If available) -->
        <div
            v-if="dailyTrend.length"
            class="mb-6 border border-black bg-white p-4"
        >
            <h3
                class="mb-3 border-b border-black pb-2 text-xs font-extrabold tracking-wider text-black uppercase"
            >
                Daily Click Activity (Recent 30 Days)
            </h3>
            <div class="flex h-24 items-end gap-1 border-b border-black pb-2">
                <div
                    v-for="point in dailyTrend"
                    :key="point.date"
                    class="flex flex-1 flex-col items-center"
                >
                    <div
                        class="w-full bg-black"
                        :style="{
                            height: `${(point.clicks / Math.max(...dailyTrend.map((d) => d.clicks), 1)) * 100}%`,
                            minHeight: '2px',
                        }"
                    />
                </div>
            </div>
            <div
                class="flex justify-between pt-1 font-mono text-[9px] text-black/60"
            >
                <span>{{ formatDate(dailyTrend[0]?.date || '') }}</span>
                <span>{{
                    formatDate(dailyTrend[dailyTrend.length - 1]?.date || '')
                }}</span>
            </div>
        </div>

        <!-- Detailed Banner Breakdown Table -->
        <div class="mb-6 border border-black bg-white">
            <div class="border-b border-black bg-black px-4 py-2 text-white">
                <h3 class="text-xs font-extrabold tracking-wider uppercase">
                    Detailed Banner Performance Breakdown
                </h3>
            </div>
            <table class="w-full border-collapse text-left text-xs">
                <thead
                    class="border-b border-black bg-slate-100 text-[10px] font-bold text-black uppercase"
                >
                    <tr>
                        <th class="border-r border-black px-4 py-2">
                            Banner Title
                        </th>
                        <th class="border-r border-black px-4 py-2">
                            Placements
                        </th>
                        <th class="border-r border-black px-4 py-2">Status</th>
                        <th class="border-r border-black px-4 py-2 text-right">
                            Clicks
                        </th>
                        <th class="px-4 py-2 text-right">Click Share</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black text-black">
                    <tr v-for="b in topBanners" :key="b.id">
                        <td class="border-r border-black px-4 py-2.5 font-bold">
                            {{ b.title }}
                            <span
                                v-if="b.link_url"
                                class="block max-w-xs truncate font-mono text-[9px] text-black/60"
                                >{{ b.link_url }}</span
                            >
                        </td>
                        <td
                            class="border-r border-black px-4 py-2.5 text-black/80 capitalize"
                        >
                            {{ b.placement.join(', ') }}
                        </td>
                        <td
                            class="border-r border-black px-4 py-2.5 font-semibold"
                        >
                            {{ b.is_active ? 'ACTIVE' : 'INACTIVE' }}
                        </td>
                        <td
                            class="border-r border-black px-4 py-2.5 text-right font-mono font-bold"
                        >
                            {{ b.click_count }}
                        </td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold">
                            {{ clickSharePercentage(b.click_count) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Monochrome Sign-off Verification Footer -->
        <div
            class="flex items-center justify-between border-t-2 border-black pt-4 text-[10px] text-black"
        >
            <div>
                <p class="font-black tracking-wider uppercase">
                    Stream xLocal Commercial Platform
                </p>
                <p class="text-black/60">
                    Verified Official Campaign Performance Record
                </p>
            </div>
            <div class="text-right font-mono text-black/70">
                <p>
                    Digital Stamp: {{ Date.now().toString(36).toUpperCase() }}
                </p>
                <p>Page 1 of 1</p>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    body {
        background-color: white !important;
        color: black !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    body * {
        visibility: hidden !important;
    }

    #printable-pdf-document,
    #printable-pdf-document * {
        visibility: visible !important;
    }

    #printable-pdf-document {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        background: white !important;
        color: black !important;
        display: block !important;
    }

    @page {
        size: A4 portrait;
        margin: 10mm 10mm 10mm 10mm;
    }
}
</style>
