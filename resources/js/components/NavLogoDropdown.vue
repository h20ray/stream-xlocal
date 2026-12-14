<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, Home, LayoutGrid } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenuButton } from '@/components/ui/sidebar';
import { canAccessDashboard } from '@/lib/roles';
import { dashboard } from '@/routes';
import { overview as partnerOverview } from '@/routes/partner';

const page = usePage();
const dashboardUrl = dashboard();

const currentUrl = computed(() => page.url);

const isOnDashboard = computed(() => {
    return (
        currentUrl.value.startsWith('/dashboard') ||
        currentUrl.value.startsWith('/admin') ||
        currentUrl.value.startsWith('/partner')
    );
});

const userRole = computed(() => {
    return (page.props.auth?.user as { role?: string } | null)?.role;
});

const canOpenPartner = computed(() => Boolean(page.props.auth?.can?.partner));

// In dashboard: provides shortcut to frontend ("Visit Home").
// In frontend: provides shortcut to dashboard ("Dashboard") or Partner Dashboard.
const hasPortalSwitch = computed(() => {
    return (
        isOnDashboard.value ||
        canAccessDashboard(userRole.value) ||
        canOpenPartner.value
    );
});
</script>

<template>
    <DropdownMenu v-if="hasPortalSwitch">
        <DropdownMenuTrigger as-child>
            <SidebarMenuButton
                size="lg"
                class="cursor-pointer data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
            >
                <AppLogo :badge="isOnDashboard ? 'admin' : 'day'" />
                <ChevronsUpDown class="ml-auto size-4 shrink-0 opacity-50" />
            </SidebarMenuButton>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
            align="start"
            :side-offset="4"
        >
            <!-- From Frontend to Dashboard (for privileged roles) -->
            <DropdownMenuItem
                v-if="!isOnDashboard && canAccessDashboard(userRole)"
                as-child
            >
                <Link
                    :href="dashboardUrl"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <LayoutGrid class="size-4 opacity-75" />
                    <span>{{ $t('menu.dashboard') }}</span>
                </Link>
            </DropdownMenuItem>

            <!-- From Frontend to Partner Dashboard (for station managers) -->
            <DropdownMenuItem
                v-else-if="!isOnDashboard && canOpenPartner"
                as-child
            >
                <Link
                    :href="partnerOverview()"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <LayoutGrid class="size-4 opacity-75" />
                    <span>{{ $t('partner.nav.dashboard') }}</span>
                </Link>
            </DropdownMenuItem>

            <!-- From Dashboard to Frontend Home -->
            <DropdownMenuItem v-if="isOnDashboard" as-child>
                <Link
                    href="/"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <Home class="size-4 opacity-75" />
                    <span>{{ $t('menu.visit_home') }}</span>
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>

    <!-- Guest on frontend: direct home link -->
    <SidebarMenuButton v-else size="lg" as-child class="cursor-pointer">
        <Link href="/">
            <AppLogo badge="day" />
        </Link>
    </SidebarMenuButton>
</template>
