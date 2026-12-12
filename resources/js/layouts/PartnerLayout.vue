<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import DashboardFloatingPlayer from '@/components/DashboardFloatingPlayer.vue';
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';
import PartnerSidebar from '@/layouts/partner/PartnerSidebar.vue';

/**
 * Partner dashboard + newsroom shell. Same sidebar shell, theme tokens and
 * light/dark behaviour as the admin (AppSidebarLayout); only the menu differs.
 */
const page = usePage();

const stationName = computed(
    () =>
        (
            (page.props as Record<string, unknown>).station as {
                name?: string;
            } | null
        )?.name ?? null,
);
</script>

<template>
    <AppShell variant="sidebar">
        <PartnerSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <OfflineBanner />
            <header
                class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-4 sm:px-6"
            >
                <SidebarTrigger class="-ml-1 size-10" />
                <h1 class="truncate text-lg font-semibold">
                    {{ stationName ?? $t('menu.platform') }}
                </h1>
            </header>
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </AppContent>
        <ImpersonationBanner />
        <DashboardFloatingPlayer />
        <Toaster />
    </AppShell>
</template>
