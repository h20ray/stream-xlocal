<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import DashboardFloatingPlayer from '@/components/DashboardFloatingPlayer.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <OfflineBanner />
            <AppSidebarHeader />
            <slot />
        </AppContent>
        <DashboardFloatingPlayer />
        <Toaster />
    </AppShell>
</template>
