<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import DashboardFloatingPlayer from '@/components/DashboardFloatingPlayer.vue';
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import PartnerSidebar from '@/layouts/partner/PartnerSidebar.vue';

/**
 * Partner dashboard + newsroom shell. Same sidebar shell, header and page
 * padding as the admin (AppSidebarLayout); only the menu differs. The current
 * station is shown in the sidebar, so the header carries no title of its own.
 */
</script>

<template>
    <AppShell variant="sidebar">
        <PartnerSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <OfflineBanner />
            <AppSidebarHeader />
            <main class="flex-1 p-6">
                <slot />
            </main>
        </AppContent>
        <ImpersonationBanner />
        <DashboardFloatingPlayer />
        <Toaster />
    </AppShell>
</template>
