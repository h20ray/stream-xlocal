<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, LayoutGrid, Radio, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/AppLogo.vue';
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
import { dashboard } from '@/routes';
import { monitoring as radioMonitoring } from '@/routes/admin/radio';
import { index as radioCategoriesIndex } from '@/routes/admin/radio/categories';
import { edit as radioSettingsEdit } from '@/routes/admin/radio/settings';
import { index as radioStationsIndex } from '@/routes/admin/radio/stations';
import { edit } from '@/routes/admin/settings/general';
import type { NavItem } from '@/types';

const page = usePage();
const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
const { t } = useI18n();

const isAdmin = computed(() => {
    const role = (page.props.auth.user as { role?: string })?.role;

    return role === 'admin' || role === 'super_admin';
});

const canAccessRadio = computed(() => {
    const role = (page.props.auth.user as { role?: string })?.role;

    return role === 'editor' || role === 'admin' || role === 'super_admin';
});

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('menu.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
]);

const radioStationsUrl = radioStationsIndex.url();
const radioCategoriesUrl = radioCategoriesIndex.url();
const radioMonitoringUrl = radioMonitoring.url();
const radioSettingsUrl = radioSettingsEdit.url();

const generalSettingsUrl = edit.url();
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />

            <!-- Radio CMS Group -->
            <SidebarGroup class="px-2 py-0" v-if="canAccessRadio">
                <SidebarGroupLabel>{{ $t('radio.admin.title') }}</SidebarGroupLabel>
                <SidebarMenu>
                    <Collapsible
                        :default-open="isCurrentOrParentUrl(radioStationsUrl) || isCurrentOrParentUrl(radioCategoriesUrl) || isCurrentOrParentUrl(radioMonitoringUrl) || isCurrentOrParentUrl(radioSettingsUrl)"
                        class="group/collapsible"
                    >
                        <SidebarMenuItem>
                            <CollapsibleTrigger as-child>
                                <SidebarMenuButton
                                    :is-active="isCurrentOrParentUrl(radioStationsUrl) || isCurrentOrParentUrl(radioCategoriesUrl) || isCurrentOrParentUrl(radioMonitoringUrl) || isCurrentOrParentUrl(radioSettingsUrl)"
                                    :tooltip="$t('radio.admin.title')"
                                >
                                    <Radio class="size-4" />
                                    <span>{{ $t('radio.admin.title') }}</span>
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
                                            :is-active="isCurrentUrl(radioStationsUrl)"
                                        >
                                            <Link :href="radioStationsUrl">
                                                <span>{{ $t('radio.stations.title') }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                    <SidebarMenuSubItem>
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="isCurrentUrl(radioCategoriesUrl)"
                                        >
                                            <Link :href="radioCategoriesUrl">
                                                <span>{{ $t('radio.categories.title') }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                    <SidebarMenuSubItem>
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="isCurrentUrl(radioMonitoringUrl)"
                                        >
                                            <Link :href="radioMonitoringUrl">
                                                <span>{{ $t('radio.monitoring.title') }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                    <SidebarMenuSubItem>
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="isCurrentUrl(radioSettingsUrl)"
                                        >
                                            <Link :href="radioSettingsUrl">
                                                <span>{{ $t('radio.settings.title') }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                </SidebarMenuSub>
                            </CollapsibleContent>
                        </SidebarMenuItem>
                    </Collapsible>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup class="px-2 py-0">
                <SidebarGroupLabel>{{ $t('menu.settings') }}</SidebarGroupLabel>
                <SidebarMenu v-if="isAdmin">
                    <Collapsible
                        :default-open="isCurrentOrParentUrl(generalSettingsUrl)"
                        class="group/collapsible"
                    >
                        <SidebarMenuItem>
                            <CollapsibleTrigger as-child>
                                <SidebarMenuButton
                                    :is-active="isCurrentOrParentUrl(generalSettingsUrl)"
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
                                            :is-active="isCurrentUrl(generalSettingsUrl)"
                                        >
                                            <Link :href="generalSettingsUrl">
                                                <span>{{ $t('menu.general') }}</span>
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
