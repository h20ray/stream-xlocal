<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminTabNav from '@/components/AdminTabNav.vue';
import { Button } from '@/components/ui/button';
import { useDateFormatter } from '@/composables/useDateFormatter';
import AndoruM3ExpressiveStudio from '@/pages/radio/components/AndoruM3ExpressiveStudio.vue';
import StationBrandingCard from './edit/components/StationBrandingCard.vue';
import StationCropDialog from './edit/components/StationCropDialog.vue';
import StationHeader from './edit/components/StationHeader.vue';
import StationNewsroomPanel from './edit/components/StationNewsroomPanel.vue';
import StationPublishCard from './edit/components/StationPublishCard.vue';
import StationTeamCard from './edit/components/StationTeamCard.vue';
import { useStationCropper } from './edit/composables/useStationCropper';
import { useStationForm } from './edit/composables/useStationForm';
import type { StationData } from './edit/composables/useStationForm';
import TabAdvanced from './edit/tabs/TabAdvanced.vue';
import TabAutomation from './edit/tabs/TabAutomation.vue';
import TabGeneral from './edit/tabs/TabGeneral.vue';
import TabLyrics from './edit/tabs/TabLyrics.vue';
import TabMetadata from './edit/tabs/TabMetadata.vue';
import TabMonitoring from './edit/tabs/TabMonitoring.vue';
import TabPremium from './edit/tabs/TabPremium.vue';
import TabSeo from './edit/tabs/TabSeo.vue';
import TabStreaming from './edit/tabs/TabStreaming.vue';

interface Category {
    id: number;
    name: string;
}

interface Collection {
    id: number;
    name: string;
    description?: string;
}

interface Network {
    id: number;
    name: string;
    slug: string;
}

const props = defineProps<{
    station: { data: StationData };
    categories: { data: Category[] };
    genres: string[];
    collections: { data: Collection[] };
    networks?: Network[];
    availableProviders?: Record<string, boolean>;
    team?: Array<{
        id: number;
        name: string;
        email: string;
        access: string;
        pending: boolean;
    }>;
    teamAccessLevels?: string[];
    backUrl?: string;
}>();

const { t } = useI18n();
const { formatDateTime } = useDateFormatter();

const page = usePage();
const siteSettings = computed(() => (page.props as any).siteSettings || {});

const tabs = [
    { id: 'general', label: t('radio.stations.tab_general') },
    { id: 'streaming', label: t('radio.stations.tab_streaming') },
    { id: 'metadata', label: t('radio.stations.tab_metadata') },
    { id: 'lyrics', label: t('radio.stations.tab_lyrics') },
    { id: 'seo', label: t('radio.stations.tab_seo') },
    { id: 'automation', label: t('radio.stations.automation_settings') },
    { id: 'monitoring', label: t('radio.stations.monitoring_panel') },
    { id: 'advanced', label: t('radio.stations.tab_advanced') },
    { id: 'premium', label: t('radio.stations.tab_premium') },
];

const activeTab = ref('general');

function syncTabFromUrl() {
    if (typeof window === 'undefined') {
        return;
    }

    const params = new URLSearchParams(window.location.search);
    const tabParam = params.get('tab');

    if (tabParam && tabs.some((t) => t.id === tabParam)) {
        activeTab.value = tabParam;
    }
}

function updateUrlTab(id: string) {
    if (typeof window === 'undefined') {
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('tab', id);
    window.history.replaceState({}, '', url.toString());
}

function selectTab(id: string) {
    activeTab.value = id;
    updateUrlTab(id);
}

onMounted(() => {
    syncTabFromUrl();
    window.addEventListener('popstate', syncTabFromUrl);
});

onUnmounted(() => {
    window.removeEventListener('popstate', syncTabFromUrl);
});

// Composables for Form and Cropper
const {
    form,
    rawTagsString,
    formattedProvider,
    isDiscoveringStream,
    isCheckingHealth,
    isRefreshingMetadata,
    submit,
    checkHealth,
    refreshMetadata,
    autoDiscoverStreamDetails,
} = useStationForm(props.station);

const {
    logoPreview,
    m3SourceLogo,
    bannerPreview,
    coverPreview,
    pwaIconPreview,
    cropperOpen,
    cropperImageSrc,
    cropperAspectRatio,
    cropperOutputWidth,
    cropperOutputHeight,
    cropperTitle,
    m3StudioOpen,
    handleFileSelect,
    handleCroppedImage,
    handleRemoveImage,
    handleM3ApplyBanner,
    handleM3ApplyLogo,
    handleM3ApplyBoth,
    handleM3SyncColor,
} = useStationCropper(props.station, form);
</script>

<template>
    <Head :title="`Edit ${station.data.name}`" />

    <div class="space-y-6 p-6">
        <!-- Station Header Bar Component -->
        <StationHeader
            :station="station.data"
            :formatted-provider="formattedProvider"
            :site-settings="siteSettings"
            :is-checking-health="isCheckingHealth"
            :is-refreshing-metadata="isRefreshingMetadata"
            :back-url="backUrl"
            @check-health="checkHealth"
            @refresh-metadata="refreshMetadata"
        />

        <!-- Sticky Horizontal Tab Navigation Bar -->
        <div
            class="sticky top-0 z-10 flex items-center justify-between gap-2 border-b border-border bg-background/95 pb-2 backdrop-blur"
        >
            <AdminTabNav
                class="flex-1"
                :tabs="tabs"
                :active="activeTab"
                @change="selectTab"
            />

            <Button
                size="sm"
                class="h-9 shrink-0 shadow-xs"
                :disabled="form.processing"
                @click="submit"
            >
                {{ $t('radio.stations.save_changes') }}
            </Button>
        </div>

        <!-- Main 2-Column Layout -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Column: Tab Panels -->
            <div class="space-y-6 lg:col-span-2">
                <TabGeneral
                    v-show="activeTab === 'general'"
                    :form="form"
                    :categories="categories"
                    :genres="genres"
                    :raw-tags-string="rawTagsString"
                    @update:raw-tags-string="rawTagsString = $event"
                />

                <TabStreaming
                    v-show="activeTab === 'streaming'"
                    :form="form"
                    :available-providers="availableProviders"
                    :is-discovering-stream="isDiscoveringStream"
                    @auto-discover="autoDiscoverStreamDetails"
                />

                <TabMetadata
                    v-show="activeTab === 'metadata'"
                    :form="form"
                    :station="station"
                    :cover-preview="coverPreview"
                    :is-discovering-stream="isDiscoveringStream"
                    @auto-discover="autoDiscoverStreamDetails"
                    @file-select="handleFileSelect"
                    @remove-image="handleRemoveImage"
                />

                <TabLyrics
                    v-show="activeTab === 'lyrics'"
                    :form="form"
                    :site-settings="siteSettings"
                />

                <TabSeo v-show="activeTab === 'seo'" :form="form" />

                <TabAutomation
                    v-show="activeTab === 'automation'"
                    :form="form"
                />

                <TabMonitoring
                    v-show="activeTab === 'monitoring'"
                    :station="station"
                    :is-probing="isCheckingHealth"
                    :is-syncing="isRefreshingMetadata"
                    :is-loading-logs="false"
                    :logs="[]"
                    :is-mounted="true"
                    :format-date-time="formatDateTime"
                    @trigger-health-probe="checkHealth"
                    @trigger-metadata-sync="refreshMetadata"
                />

                <TabAdvanced
                    v-show="activeTab === 'advanced'"
                    :form="form"
                    :collections="collections"
                    :networks="networks"
                />

                <TabPremium
                    v-show="activeTab === 'premium'"
                    :form="form"
                    :pwa-icon-preview="pwaIconPreview"
                    @file-select="handleFileSelect"
                    @remove-image="handleRemoveImage"
                />

                <StationNewsroomPanel
                    v-show="activeTab === 'premium'"
                    :station-id="station.data.id"
                    :is-premium="station.data.is_premium ?? false"
                    :settings="station.data.settings_json?.newsroom"
                    :alias="station.data.custom_slug || station.data.slug"
                />
            </div>

            <!-- Right Column: Media Branding & Publish Settings -->
            <div class="space-y-6">
                <StationBrandingCard
                    :logo-preview="logoPreview"
                    :banner-preview="bannerPreview"
                    @file-select="handleFileSelect"
                    @remove-image="handleRemoveImage"
                    @open-m3-studio="m3StudioOpen = true"
                />

                <StationPublishCard :form="form" />

                <StationTeamCard
                    v-if="team && teamAccessLevels"
                    :station-id="station.data.id"
                    :members="team"
                    :access-levels="teamAccessLevels"
                />
            </div>
        </div>

        <!-- Image Cropper Dialog -->
        <StationCropDialog
            v-model:open="cropperOpen"
            :image-src="cropperImageSrc"
            :aspect-ratio="cropperAspectRatio"
            :output-width="cropperOutputWidth"
            :output-height="cropperOutputHeight"
            :title="cropperTitle"
            @crop="handleCroppedImage"
        />

        <!-- andoruM3 Expressive Studio Dialog -->
        <AndoruM3ExpressiveStudio
            v-model:open="m3StudioOpen"
            :initial-image="m3SourceLogo"
            :initial-seed-color="form.primary_color"
            :station-name="form.name"
            @apply-banner="handleM3ApplyBanner"
            @apply-logo="handleM3ApplyLogo"
            @apply-both="handleM3ApplyBoth"
            @sync-color="handleM3SyncColor"
        />
    </div>
</template>
