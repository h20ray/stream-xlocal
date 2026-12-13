<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Image,
    LayoutDashboard,
    Palette,
    Search,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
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
import type { NavItem } from '@/types';

/**
 * Partner sidebar on the shared shadcn sidebar (same shell as the admin).
 * Station managers see the station menu; newsroom-only members (reporters)
 * see just the "Berita" section.
 */
const { t } = useI18n();
const page = usePage();

const station = computed(
    () =>
        (page.props as Record<string, unknown>).station as {
            name: string;
            logo_url: string | null;
        } | null,
);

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
                    <SidebarMenuButton size="lg" class="pointer-events-none">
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
                    </SidebarMenuButton>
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

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
