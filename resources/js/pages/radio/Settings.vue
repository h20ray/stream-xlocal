<script setup lang="ts">
import RadioSettingsPage from './RadioSettingsPage.vue';

interface SettingsData {
    radio_cache_ttl: number;
    radio_health_interval: number;
    radio_metadata_interval: number;
    radio_request_timeout: number;
    radio_retry_count: number;
    radio_stream_protection_enabled?: boolean;
    radio_stream_offloading_enabled?: boolean;
    genius_api_token?: string;
}

defineProps<{
    settings: SettingsData;
}>();
</script>

<template>
    <RadioSettingsPage :settings="settings" />
</template>
