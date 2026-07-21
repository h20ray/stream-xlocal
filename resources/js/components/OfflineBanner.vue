<script setup lang="ts">
import { WifiOff } from '@lucide/vue';
import { useNetworkStatus } from '@/composables/useNetworkStatus';

const { isOnline } = useNetworkStatus();
</script>

<template>
    <div
        v-if="!isOnline"
        class="sticky top-0 z-50 flex w-full animate-in items-center justify-center gap-2 bg-destructive px-4 py-2 text-center text-xs font-medium text-destructive-foreground transition-all duration-300 fade-in slide-in-from-top-4"
    >
        <WifiOff class="size-3.5 animate-pulse" />
        <span>{{ $t('settings.pwa.offline_notice') }}</span>
    </div>
</template>
