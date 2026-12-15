<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Check,
    ChevronsUpDown,
    History,
    Home,
    Image,
    LayoutDashboard,
    LayoutGrid,
    Palette,
    Search,
    SlidersHorizontal,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import PartnerNewsNav from '@/layouts/partner/PartnerNewsNav.vue';
import { canAccessDashboard as canAccessDashboardRole } from '@/lib/roles';
import { dashboard } from '@/routes';
import { switchStation } from '@/routes/partner';
import type { NavItem } from '@/types';

type PartnerStationOption = {
    id: number;
    name: string;
    logo_url: string | null;
};

/**
 * Partner sidebar on the shared shadcn sidebar (same shell as the admin).
 * Station managers see the station menu; newsroom-only members (reporters)
 * see just the "Berita" section.
 */
const { t } = useI18n();
const page = usePage();

const partnerStations = computed(
    () =>
        ((page.props as Record<string, unknown>).partnerStations as
            PartnerStationOption[] | undefined) ?? [],
);

// Resolved from the session-backed shared prop, not the page's `station`
// prop: newsroom pages pass their own newsroom station under that name.
const station = computed<PartnerStationOption | null>(() => {
    const activeId = (page.props as Record<string, unknown>)
        .activePartnerStationId as number | null | undefined;

    return partnerStations.value.find((item) => item.id === activeId) ?? null;
});

const userRole = computed(
    () => (page.props.auth?.user as { role?: string } | undefined)?.role,
);

const canAccessDashboard = computed(() =>
    canAccessDashboardRole(userRole.value),
);

function selectStation(stationId: number): void {
    if (station.value?.id === stationId) {
        return;
    }

    router.post(
        switchStation.url(),
        { station_id: stationId },
        { preserveScroll: true },
    );
}

// Server-computed: radio-manager role AND an owned/managed station. Global
// admins without a station only get the newsroom section.
const canOpenPartner = computed(() => page.props.auth?.can?.partner ?? false);

const stationNavItems = computed<NavItem[]>(() =>
    canOpenPartner.value
        ? [
              {
                  title: t('partner.nav.overview'),
                  href: '/partner',
                  icon: LayoutDashboard,
              },
              {
                  title: t('partner.nav.profile'),
                  href: '/partner/profile',
                  icon: SlidersHorizontal,
              },
              {
                  title: t('partner.nav.branding'),
                  href: '/partner/branding',
                  icon: Palette,
              },
              {
                  title: t('partner.nav.seo'),
                  href: '/partner/seo',
                  icon: Search,
              },
              {
                  title: t('partner.nav.analytics'),
                  href: '/partner/analytics',
                  icon: BarChart3,
              },
              {
                  title: t('partner.nav.history'),
                  href: '/partner/history',
                  icon: History,
              },
              {
                  title: t('partner.nav.media'),
                  href: '/partner/media',
                  icon: Image,
              },
              {
                  title: t('partner.nav.team'),
                  href: '/partner/team',
                  icon: Users,
              },
          ]
        : [],
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <SidebarMenuButton
                                size="lg"
                                class="cursor-pointer data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                            >
                                <img
                                    v-if="station?.logo_url"
                                    :src="station.logo_url"
                                    alt=""
                                    class="size-8 shrink-0 rounded-md object-cover"
                                />
                                <AppLogoIcon v-else class="size-8 shrink-0" />
                                <span class="truncate font-semibold">
                                    {{ station?.name ?? $t('menu.platform') }}
                                </span>
                                <ChevronsUpDown
                                    class="ml-auto size-4 shrink-0 opacity-50"
                                />
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                            align="start"
                            :side-offset="4"
                        >
                            <template v-if="partnerStations.length > 1">
                                <DropdownMenuLabel
                                    class="text-xs text-muted-foreground"
                                >
                                    {{ $t('partner.nav.switch_station') }}
                                </DropdownMenuLabel>
                                <DropdownMenuItem
                                    v-for="item in partnerStations"
                                    :key="item.id"
                                    class="cursor-pointer gap-2"
                                    @click="selectStation(item.id)"
                                >
                                    <img
                                        v-if="item.logo_url"
                                        :src="item.logo_url"
                                        alt=""
                                        class="size-5 shrink-0 rounded object-cover"
                                    />
                                    <AppLogoIcon
                                        v-else
                                        class="size-5 shrink-0"
                                    />
                                    <span class="truncate">{{
                                        item.name
                                    }}</span>
                                    <Check
                                        v-if="item.id === station?.id"
                                        class="ml-auto size-4 shrink-0"
                                    />
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                            </template>

                            <DropdownMenuItem as-child>
                                <Link
                                    href="/"
                                    class="flex w-full cursor-pointer items-center gap-2"
                                >
                                    <Home class="size-4 opacity-75" />
                                    <span>{{ $t('menu.visit_home') }}</span>
                                </Link>
                            </DropdownMenuItem>

                            <DropdownMenuItem
                                v-if="canAccessDashboard"
                                as-child
                            >
                                <Link
                                    :href="dashboard()"
                                    class="flex w-full cursor-pointer items-center gap-2"
                                >
                                    <LayoutGrid class="size-4 opacity-75" />
                                    <span>{{ $t('menu.dashboard') }}</span>
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <template v-if="stationNavItems.length">
                <SidebarGroupLabel class="px-4">
                    {{ $t('partner.nav.station') }}
                </SidebarGroupLabel>
                <NavMain :items="stationNavItems" />
            </template>
            <PartnerNewsNav />
        </SidebarContent>

        <SidebarFooter
            :class="{ 'pb-12': Boolean(page.props.auth?.impersonator) }"
        >
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
