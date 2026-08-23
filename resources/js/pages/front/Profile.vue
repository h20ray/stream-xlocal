<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import FavoriteStationsGrid from './profile/FavoriteStationsGrid.vue';
import ProfileHero from './profile/ProfileHero.vue';
import ProfileStatsGrid from './profile/ProfileStatsGrid.vue';
import RecentStationsList from './profile/RecentStationsList.vue';
import type { ProfileInfo, Rewards, StationCard, Stats } from './profile/types';

const props = defineProps<{
    profile: ProfileInfo;
    rewards: Rewards;
    stats: Stats;
    recentStations: StationCard[];
    favoriteStations: StationCard[];
}>();

const { t } = useI18n();
const page = usePage();
const siteSettings = computed(
    () =>
        (page.props.siteSettings as {
            seo_default_description?: string;
            seo_default_og_image?: string;
        }) || {},
);
const profileDescription = computed(
    () =>
        props.profile.bio ||
        t('profile.seo.description', {
            name: props.profile.name,
            username: props.profile.username,
        }),
);
</script>

<template>
    <Head :title="profile.name">
        <meta
            name="description"
            :content="profile.bio || siteSettings.seo_default_description || ''"
        />
        <meta property="og:title" :content="profile.name" />
        <meta property="og:description" :content="profileDescription" />
        <meta
            property="og:image"
            :content="
                profile.banner_url ||
                profile.avatar_url ||
                siteSettings.seo_default_og_image ||
                ''
            "
        />
    </Head>

    <div class="space-y-6">
        <ProfileHero :profile="profile" />

        <ProfileStatsGrid :rewards="rewards" :stats="stats" />

        <div class="grid gap-6 lg:grid-cols-2">
            <RecentStationsList :stations="recentStations" />
            <FavoriteStationsGrid :stations="favoriteStations" />
        </div>
    </div>
</template>
