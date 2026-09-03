<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ChevronDown,
    Compass,
    Home,
    Layers,
    LayoutGrid,
    PackageOpen,
    Radio,
    Settings,
    Star,
    TrendingUp,
    UserRound,
} from '@lucide/vue';
import { computed } from 'vue';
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
import { useProfile } from '@/composables/useProfile';
import {
    canAccessDashboard as canAccessDashboardRole,
    canAccessRadio as canAccessRadioRole,
    isAdmin as isAdminRole,
} from '@/lib/roles';
import { dashboard } from '@/routes';
import { edit } from '@/routes/admin/settings/general';
import { edit as editPwa } from '@/routes/admin/settings/pwa';
import { edit as editTheme } from '@/routes/admin/settings/theme';
import { index as indexUsers } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const page = usePage();
const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
const { t } = useI18n();
const { profileUrl } = useProfile();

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

const isRewardPluginEnabled = computed(
    () =>
        (page.props.siteSettings as { reward_plugin_enabled?: boolean })
            ?.reward_plugin_enabled ?? false,
);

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

    if (key === 'radio' || key === 'banner' || key === 'reward') {
        return canAccessRadio.value;
    }

    return isAdmin.value;
};

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('menu.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
]);

const generalSettingsUrl = edit.url();
const themeSettingsUrl = editTheme.url();
const pwaSettingsUrl = editPwa.url();
const usersUrl = indexUsers.url();

const hasActiveChild = (items: any[]) => {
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

                <!-- Dynamic Groups -->
                <template
                    v-for="(items, groupKey) in page.props.menu as any"
                    :key="groupKey"
                >
                    <SidebarGroup
                        class="px-2 py-0"
                        v-if="canAccessGroup(groupKey)"
                    >
                        <SidebarGroupLabel>{{
                            $t(`${groupKey}.admin.title`)
                        }}</SidebarGroupLabel>
                        <SidebarMenu>
                            <Collapsible
                                :default-open="
                                    String(groupKey) === 'radio' ||
                                    hasActiveChild(items)
                                "
                                class="group/collapsible"
                            >
                                <SidebarMenuItem>
                                    <CollapsibleTrigger as-child>
                                        <SidebarMenuButton
                                            :is-active="hasActiveChild(items)"
                                            :tooltip="
                                                $te(
                                                    `${groupKey}.admin.sidebar_button`,
                                                )
                                                    ? $t(
                                                          `${groupKey}.admin.sidebar_button`,
                                                      )
                                                    : $t(
                                                          `${groupKey}.admin.title`,
                                                      )
                                            "
                                        >
                                            <Radio class="size-4" />
                                            <span>{{
                                                $te(
                                                    `${groupKey}.admin.sidebar_button`,
                                                )
                                                    ? $t(
                                                          `${groupKey}.admin.sidebar_button`,
                                                      )
                                                    : $t(
                                                          `${groupKey}.admin.title`,
                                                      )
                                            }}</span>
                                            <ChevronDown
                                                class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-180"
                                            />
                                        </SidebarMenuButton>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent>
                                        <SidebarMenuSub>
                                            <SidebarMenuSubItem
                                                v-for="item in items"
                                                :key="item.url"
                                            >
                                                <SidebarMenuSubButton
                                                    as-child
                                                    :is-active="
                                                        isCurrentUrl(item.url)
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

                <SidebarGroup v-if="isAdmin" class="px-2 py-0">
                    <SidebarGroupLabel>{{
                        $t('menu.settings')
                    }}</SidebarGroupLabel>
                    <SidebarMenu>
                        <Collapsible
                            :default-open="
                                isCurrentOrParentUrl(generalSettingsUrl) ||
                                isCurrentOrParentUrl(themeSettingsUrl) ||
                                isCurrentOrParentUrl(pwaSettingsUrl) ||
                                isCurrentOrParentUrl(usersUrl)
                            "
                            class="group/collapsible"
                        >
                            <SidebarMenuItem>
                                <CollapsibleTrigger as-child>
                                    <SidebarMenuButton
                                        :is-active="
                                            isCurrentOrParentUrl(
                                                generalSettingsUrl,
                                            ) ||
                                            isCurrentOrParentUrl(
                                                themeSettingsUrl,
                                            ) ||
                                            isCurrentOrParentUrl(
                                                pwaSettingsUrl,
                                            ) ||
                                            isCurrentOrParentUrl(usersUrl)
                                        "
                                        :tooltip="$t('menu.settings')"
                                    >
                                        <Settings />
                                        <span>{{ $t('menu.settings') }}</span>
                                        <ChevronDown
                                            class="ml-auto size-4 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-180"
                                        />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <SidebarMenuSub>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    isCurrentUrl(
                                                        generalSettingsUrl,
                                                    )
                                                "
                                            >
                                                <Link
                                                    :href="generalSettingsUrl"
                                                >
                                                    <span>{{
                                                        $t('menu.general')
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    isCurrentUrl(
                                                        themeSettingsUrl,
                                                    )
                                                "
                                            >
                                                <Link :href="themeSettingsUrl">
                                                    <span>{{
                                                        $t('menu.theme')
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    isCurrentUrl(pwaSettingsUrl)
                                                "
                                            >
                                                <Link :href="pwaSettingsUrl">
                                                    <span>{{
                                                        $t('menu.pwa')
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                        </SidebarMenuSubItem>
                                        <SidebarMenuSubItem>
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    isCurrentOrParentUrl(
                                                        usersUrl,
                                                    )
                                                "
                                            >
                                                <Link :href="usersUrl">
                                                    <span>{{
                                                        $t('menu.users')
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
                                <Link href="/top-chart">
                                    <TrendingUp class="size-4" />
                                    <span>{{ $t('front.nav.top_chart') }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-if="isRewardPluginEnabled">
                            <SidebarMenuButton
                                as-child
                                :tooltip="$t('rewards.nav.my_rewards')"
                                :is-active="isCurrentUrl('/rewards')"
                            >
                                <Link href="/rewards">
                                    <Star class="size-4" />
                                    <span>{{
                                        $t('rewards.nav.my_rewards')
                                    }}</span>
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
                                :tooltip="$t('profile.nav.my_profile')"
                                :is-active="
                                    isCurrentUrl(profileUrl) ||
                                    isCurrentUrl('/profile')
                                "
                            >
                                <Link :href="profileUrl">
                                    <UserRound class="size-4" />
                                    <span>{{
                                        $t('profile.nav.my_profile')
                                    }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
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
