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

    return props.topBanners.find((b) => b.id === props.selectedBannerId) || null;
});

const activeBannersCount = computed(() => props.topBanners.filter((b) => b.is_active).length);

const topBanner = computed(() => {
    if (!props.topBanners.length) {
        return null;
    }

    return [...props.topBanners].sort((a, b) => b.click_count - a.click_count)[0];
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
    <div id="printable-pdf-document" class="hidden print:block font-sans text-black bg-white p-8">
        <!-- Monochrome Document Header -->
        <div class="flex items-start justify-between border-b-2 border-black pb-5 mb-6">
            <div>
                <div class="flex items-center gap-3">
                    <span class="text-2xl font-black tracking-widest text-black uppercase">STREAM XLOCAL</span>
                    <span class="text-[9px] font-bold uppercase tracking-widest border border-black px-2 py-0.5 text-black">
                        OFFICIAL CAMPAIGN AUDIT
                    </span>
                </div>
                <h1 class="text-xl font-bold text-black mt-2">
                    {{ activeBannerObject ? `Campaign Report: ${activeBannerObject.title}` : 'Global Banner Analytics Report' }}
                </h1>
                <p class="text-xs text-black/70 mt-0.5">
                    Generated on {{ reportDate }}
                </p>
            </div>
            <div class="text-right text-xs text-black/80 space-y-1">
                <p class="font-bold text-black uppercase tracking-wider">Ad Engine Analytics</p>
                <p>Scope: {{ activeBannerObject ? 'Single Banner' : 'All Banners' }}</p>
                <p class="font-mono text-black/60">ID: REP-{{ Date.now().toString().slice(-8) }}</p>
            </div>
        </div>

        <!-- Single Banner Filter Metadata Box -->
        <div v-if="activeBannerObject" class="mb-6 border border-black p-4 rounded-none bg-white text-xs">
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <span class="text-black/60 font-semibold block uppercase text-[9px] tracking-wider">Campaign Title</span>
                    <span class="font-bold text-black">{{ activeBannerObject.title }}</span>
                </div>
                <div>
                    <span class="text-black/60 font-semibold block uppercase text-[9px] tracking-wider">Target Destination</span>
                    <span class="font-bold text-black truncate block font-mono">{{ activeBannerObject.link_url || 'None' }}</span>
                </div>
                <div>
                    <span class="text-black/60 font-semibold block uppercase text-[9px] tracking-wider">Placements & Status</span>
                    <span class="font-bold text-black capitalize">{{ activeBannerObject.placement.join(', ') }} • {{ activeBannerObject.is_active ? 'ACTIVE' : 'INACTIVE' }}</span>
                </div>
            </div>
        </div>

        <!-- Monochrome Executive KPI Grid (4 Columns) -->
        <div class="grid grid-cols-4 gap-4 mb-6">
            <div class="border border-black p-4 bg-white">
                <p class="text-[9px] font-extrabold uppercase tracking-wider text-black/70">Total Campaign Clicks</p>
                <p class="text-3xl font-black text-black mt-1">{{ totalClicks }}</p>
                <p class="text-[9px] text-black/50 mt-1 uppercase">Verified Clicks</p>
            </div>
            <div class="border border-black p-4 bg-white">
                <p class="text-[9px] font-extrabold uppercase tracking-wider text-black/70">Active Banners</p>
                <p class="text-3xl font-black text-black mt-1">{{ activeBannersCount }} <span class="text-xs font-normal text-black/50">/ {{ topBanners.length }}</span></p>
                <p class="text-[9px] text-black/50 mt-1 uppercase">Live Units</p>
            </div>
            <div class="border border-black p-4 bg-white">
                <p class="text-[9px] font-extrabold uppercase tracking-wider text-black/70">Top Banner</p>
                <p class="text-base font-bold text-black mt-1 truncate">{{ topBanner?.title || '-' }}</p>
                <p v-if="topBanner" class="text-[9px] text-black/60">{{ topBanner.click_count }} Clicks</p>
            </div>
            <div class="border border-black p-4 bg-white">
                <p class="text-[9px] font-extrabold uppercase tracking-wider text-black/70">Avg Clicks / Banner</p>
                <p class="text-3xl font-black text-black mt-1">{{ avgClicksPerBanner }}</p>
                <p class="text-[9px] text-black/50 mt-1 uppercase">Average</p>
            </div>
        </div>

        <!-- Monochrome Page Placement Breakdown Section -->
        <div class="mb-6 border border-black p-4 bg-white">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-black border-b border-black pb-2 mb-3">
                Page Placement Distribution
            </h3>
            <div class="grid grid-cols-2 gap-6">
                <div v-for="pb in pageBreakdown" :key="pb.page" class="space-y-1">
                    <div class="flex justify-between text-xs font-bold text-black">
                        <span class="capitalize">{{ pb.page }} Placement</span>
                        <span class="font-mono">{{ pb.clicks }} Clicks ({{ clickSharePercentage(pb.clicks) }})</span>
                    </div>
                    <div class="h-3 w-full bg-slate-100 rounded-none border border-black overflow-hidden">
                        <div class="h-full bg-black" :style="{ width: clickSharePercentage(pb.clicks) }" />
                    </div>
                </div>
            </div>
        </div>

        <!-- 30-Day Click Trend Summary Table (If available) -->
        <div v-if="dailyTrend.length" class="mb-6 border border-black bg-white p-4">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-black border-b border-black pb-2 mb-3">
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
                            height: `${(point.clicks / (Math.max(...dailyTrend.map(d => d.clicks), 1))) * 100}%`,
                            minHeight: '2px',
                        }"
                    />
                </div>
            </div>
            <div class="flex justify-between text-[9px] font-mono text-black/60 pt-1">
                <span>{{ formatDate(dailyTrend[0]?.date || '') }}</span>
                <span>{{ formatDate(dailyTrend[dailyTrend.length - 1]?.date || '') }}</span>
            </div>
        </div>

        <!-- Detailed Banner Breakdown Table -->
        <div class="mb-6 border border-black bg-white">
            <div class="bg-black text-white px-4 py-2 border-b border-black">
                <h3 class="text-xs font-extrabold uppercase tracking-wider">
                    Detailed Banner Performance Breakdown
                </h3>
            </div>
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100 border-b border-black text-black uppercase font-bold text-[10px]">
                    <tr>
                        <th class="px-4 py-2 border-r border-black">Banner Title</th>
                        <th class="px-4 py-2 border-r border-black">Placements</th>
                        <th class="px-4 py-2 border-r border-black">Status</th>
                        <th class="px-4 py-2 border-r border-black text-right">Clicks</th>
                        <th class="px-4 py-2 text-right">Click Share</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black text-black">
                    <tr v-for="b in topBanners" :key="b.id">
                        <td class="px-4 py-2.5 font-bold border-r border-black">
                            {{ b.title }}
                            <span v-if="b.link_url" class="block text-[9px] font-mono text-black/60 truncate max-w-xs">{{ b.link_url }}</span>
                        </td>
                        <td class="px-4 py-2.5 capitalize border-r border-black text-black/80">{{ b.placement.join(', ') }}</td>
                        <td class="px-4 py-2.5 border-r border-black font-semibold">
                            {{ b.is_active ? 'ACTIVE' : 'INACTIVE' }}
                        </td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold border-r border-black">{{ b.click_count }}</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold">{{ clickSharePercentage(b.click_count) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Monochrome Sign-off Verification Footer -->
        <div class="border-t-2 border-black pt-4 flex items-center justify-between text-[10px] text-black">
            <div>
                <p class="font-black uppercase tracking-wider">Stream xLocal Commercial Platform</p>
                <p class="text-black/60">Verified Official Campaign Performance Record</p>
            </div>
            <div class="text-right font-mono text-black/70">
                <p>Digital Stamp: {{ Date.now().toString(36).toUpperCase() }}</p>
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
