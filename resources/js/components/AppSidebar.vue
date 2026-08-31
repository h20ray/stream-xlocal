<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, LayoutGrid, Radio, Settings } from '@lucide/vue';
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
import {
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

const isAdmin = computed(() => {
    const role = (page.props.auth.user as { role?: string })?.role;

    return isAdminRole(role);
});

const canAccessRadio = computed(() => {
    const role = (page.props.auth.user as { role?: string })?.role;

    return canAccessRadioRole(role);
});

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
            <NavMain :items="mainNavItems" />

            <!-- Dynamic Groups -->
            <template
                v-for="(items, groupKey) in page.props.menu as any"
                :key="groupKey"
            >
                <SidebarGroup
                    class="px-2 py-0"
                    v-if="
                        String(groupKey) === 'radio' ||
                        String(groupKey) === 'banner'
                            ? canAccessRadio
                            : true
                    "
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
                                                : $t(`${groupKey}.admin.title`)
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
                                                : $t(`${groupKey}.admin.title`)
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

            <SidebarGroup class="px-2 py-0">
                <SidebarGroupLabel>{{ $t('menu.settings') }}</SidebarGroupLabel>
                <SidebarMenu v-if="isAdmin">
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
                                        isCurrentOrParentUrl(pwaSettingsUrl) ||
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
                                                isCurrentUrl(generalSettingsUrl)
                                            "
                                        >
                                            <Link :href="generalSettingsUrl">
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
                                                isCurrentUrl(themeSettingsUrl)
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
                                                isCurrentOrParentUrl(usersUrl)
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
        </SidebarContent>

        <SidebarFooter>
            <SidebarTools />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
