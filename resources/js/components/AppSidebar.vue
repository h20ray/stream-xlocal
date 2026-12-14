<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    Compass,
    Gift,
    Home,
    Image as ImageIcon,
    Layers,
    LayoutGrid,
    PackageOpen,
    Radio,
    Settings,
    TrendingUp,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Component } from 'vue';
import { useI18n } from 'vue-i18n';
import NavLogoDropdown from '@/components/NavLogoDropdown.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import SidebarTools from '@/components/SidebarTools.vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import {
    canAccessDashboard as canAccessDashboardRole,
    canAccessRadio as canAccessRadioRole,
    isAdmin as isAdminRole,
} from '@/lib/roles';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
const { t } = useI18n();

const userRole = computed(() => {
    return (page.props.auth?.user as { role?: string } | undefined)?.role;
});

const canAccessDashboard = computed(() => {
    return canAccessDashboardRole(userRole.value);
});

const isAdmin = computed(() => {
    return isAdminRole(userRole.value);
});

const canAccessRadio = computed(() => {
    return canAccessRadioRole(userRole.value);
});

const isTopChartEnabled = computed(
    () =>
        !!(page.props.siteSettings as { top_chart_enabled?: boolean })
            ?.top_chart_enabled,
);

const isPtcgPluginEnabled = computed(
    () =>
        !!(page.props.siteSettings as { ptcg_plugin_enabled?: boolean })
            ?.ptcg_plugin_enabled,
);

const canAccessGroup = (groupKey: string | number) => {
    if (!canAccessDashboard.value) {
        return false;
    }

    const key = String(groupKey);

    if (key === 'radio' || key === 'banner') {
        return canAccessRadio.value;
    }

    if (key === 'reward') {
        return Boolean(page.props.auth?.can?.reward?.manage);
    }

    return isAdmin.value;
};

type MenuGroup = {
    label: string;
    icon: string | null;
    items: Array<{ title: string; url: string }>;
};

// Admin nav groups shared from the backend MenuRegistry, filtered by the
// client-side role gate (route-level authorization stays server-side).
const adminMenu = computed<Record<string, MenuGroup>>(() => {
    const menu =
        (page.props.menu as Record<string, MenuGroup> | undefined) ?? {};

    return Object.fromEntries(
        Object.entries(menu).filter(([groupKey]) => canAccessGroup(groupKey)),
    );
});

// Group icon keys arrive as strings from the backend; resolve them to lucide
// components here since components cannot cross the Inertia serialization
// boundary.
const groupIcons: Record<string, Component> = {
    radio: Radio,
    image: ImageIcon,
    gift: Gift,
    settings: Settings,
};

const groupIcon = (icon: string | null): Component =>
    (icon && groupIcons[icon]) || Layers;

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('menu.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
]);

const hasActiveChild = (items: MenuGroup['items']) => {
    return items ? items.some((item) => isCurrentOrParentUrl(item.url)) : false;
};
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <NavLogoDropdown />
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <!-- Staff / Admin Navigation -->
            <template v-if="canAccessDashboard">
                <NavMain :items="mainNavItems" />

                <!-- Dynamic Groups (server-driven via MenuRegistry) -->
                <SidebarGroup
                    v-for="(group, groupKey) in adminMenu"
                    :key="groupKey"
                    class="px-2 py-0"
                >
                    <SidebarGroupLabel>{{ $t(group.label) }}</SidebarGroupLabel>
                    <SidebarMenu>
                        <Collapsible
                            :default-open="
                                String(groupKey) === 'radio' ||
                                hasActiveChild(group.items)
                            "
                            class="group/collapsible"
                        >
                            <SidebarMenuItem>
                                <CollapsibleTrigger as-child>
                                    <SidebarMenuButton
                                        :is-active="hasActiveChild(group.items)"
                                        :tooltip="
                                            $te(
                                                `${groupKey}.admin.sidebar_button`,
                                            )
                                                ? $t(
                                                      `${groupKey}.admin.sidebar_button`,
                                                  )
                                                : $t(group.label)
                                        "
                                    >
                                        <component
                                            :is="groupIcon(group.icon)"
                                            class="size-4"
                                        />
                                        <span>{{
                                            $te(
                                                `${groupKey}.admin.sidebar_button`,
                                            )
                                                ? $t(
                                                      `${groupKey}.admin.sidebar_button`,
                                                  )
                                                : $t(group.label)
                                        }}</span>
                                        <ChevronDown
                                            class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-180"
                                        />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <SidebarMenuSub>
                                        <SidebarMenuSubItem
                                            v-for="item in group.items"
                                            :key="item.url"
                                        >
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    isCurrentOrParentUrl(
                                                        item.url,
                                                    )
                                                "
                                            >
                                                <Link :href="item.url">
                                                    <span>{{
                                                        $t(item.title)
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                    </SidebarMenuSub>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        </Collapsible>
                    </SidebarMenu>
                </SidebarGroup>
            </template>

            <!-- Listener / User Role Navigation -->
            <template v-else>
                <SidebarGroup>
                    <SidebarGroupLabel>{{
                        $t('menu.platform')
                    }}</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('front.nav.home')"
                                :is-active="isCurrentUrl('/')"
                            >
                                <Link href="/">
                                    <Home class="size-4" />
                                    <span>{{ $t('front.nav.home') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('front.nav.discover')"
                                :is-active="isCurrentUrl('/discover')"
                            >
                                <Link href="/discover">
                                    <Compass class="size-4" />
                                    <span>{{ $t('front.nav.discover') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-if="isTopChartEnabled">
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('front.nav.top_chart')"
                                :is-active="isCurrentUrl('/top-chart')"
                            >
                                <Link
                                    href="/top-chart"
                                    prefetch="hover"
                                    :cache-for="['30s', '1m']"
                                >
                                    <TrendingUp class="size-4" />
                                    <span>{{ $t('front.nav.top_chart') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>

                <SidebarGroup v-if="isPtcgPluginEnabled">
                    <SidebarGroupLabel>{{
                        $t('ptcg.nav.title')
                    }}</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('ptcg.nav.binder')"
                                :is-active="isCurrentUrl('/ptcg/binder')"
                            >
                                <Link href="/ptcg/binder">
                                    <Layers class="size-4" />
                                    <span>{{ $t('ptcg.nav.binder') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('ptcg.nav.pack_shop')"
                                :is-active="isCurrentUrl('/ptcg/packs')"
                            >
                                <Link href="/ptcg/packs">
                                    <PackageOpen class="size-4" />
                                    <span>{{ $t('ptcg.nav.pack_shop') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>

                <SidebarGroup>
                    <SidebarGroupLabel>{{
                        $t('menu.settings')
                    }}</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('menu.settings')"
                                :is-active="isCurrentOrParentUrl('/settings')"
                            >
                                <Link href="/settings/profile">
                                    <Settings class="size-4" />
                                    <span>{{ $t('menu.settings') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </template>
        </SidebarContent>

        <SidebarFooter>
            <SidebarTools />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
