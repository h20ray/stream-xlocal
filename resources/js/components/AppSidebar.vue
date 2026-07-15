<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, LayoutGrid, Settings } from '@lucide/vue';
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
import { edit } from '@/routes/admin/settings/general';
import type { NavItem } from '@/types';

const page = usePage();
const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
const { t } = useI18n();

const isAdmin = computed(() => {
    const role = (page.props.auth.user as { role?: string })?.role;

    return role === 'admin' || role === 'super_admin';
});

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('menu.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
]);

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
