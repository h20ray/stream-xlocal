<script setup lang="ts">
import RadioSettingsPage from './RadioSettingsPage.vue';
import type { SettingsData } from './RadioSettingsPage.vue';

defineProps<{
    settings: SettingsData;
}>();
</script>

<template>
    <RadioSettingsPage :settings="settings" />
</template>
