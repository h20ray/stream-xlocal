<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Compass, ChevronsUpDown, Home, LayoutGrid, Radio } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenuButton } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';

const page = usePage();
const isLoggedIn = computed(() => !!page.props.auth?.user);
const dashboardUrl = dashboard();

const currentUrl = computed(() => page.url);

const isOnHome = computed(() => {
    return currentUrl.value === '/' || currentUrl.value.startsWith('/?');
});

const isOnDashboard = computed(() => {
    return (
        currentUrl.value.startsWith('/dashboard') ||
        currentUrl.value.startsWith('/admin') ||
        currentUrl.value.startsWith('/partner')
    );
});

const isOnDiscover = computed(() => {
    return currentUrl.value.startsWith('/discover');
});

const isOnRadio = computed(() => {
    return currentUrl.value.startsWith('/radio');
});
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <SidebarMenuButton
                size="lg"
                class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
            >
                <AppLogo />
                <ChevronsUpDown class="ml-auto size-4 shrink-0 opacity-50" />
            </SidebarMenuButton>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
            align="start"
            :side-offset="4"
        >
            <DropdownMenuItem v-if="isLoggedIn && !isOnDashboard" as-child>
                <Link
                    :href="dashboardUrl"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <LayoutGrid class="size-4 opacity-75" />
                    <span>{{ $t('menu.dashboard') }}</span>
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem v-if="!isOnHome" as-child>
                <Link
                    href="/"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <Home class="size-4 opacity-75" />
                    <span>{{ $t('menu.visit_home') }}</span>
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem v-if="!isOnDiscover" as-child>
                <Link
                    href="/discover"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <Compass class="size-4 opacity-75" />
                    <span>{{ $t('front.nav.discover') }}</span>
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem v-if="!isOnRadio" as-child>
                <Link
                    href="/radio"
                    class="flex w-full cursor-pointer items-center gap-2"
                >
                    <Radio class="size-4 opacity-75" />
                    <span>{{ $t('front.browse.stations') }}</span>
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
