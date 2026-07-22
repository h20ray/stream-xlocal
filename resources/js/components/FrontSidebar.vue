<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Compass,
    Download,
    Home,
    LayoutDashboard,
    LogIn,
    Radio,
    UserPlus,
    X,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/AppLogo.vue';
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
} from '@/components/ui/sidebar';
import { usePwaInstall } from '@/composables/usePwaInstall';

const page = usePage();
const { t } = useI18n();
const { isInstallable, showIosPrompt, closeIosPrompt, install } = usePwaInstall();

const isLoggedIn = computed(() => !!page.props.auth?.user);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup>
                <SidebarGroupLabel>{{ t('menu.platform') }}</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/">
                                <Home class="size-4" />
                                <span>{{ t('front.nav.home') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/discover">
                                <Compass class="size-4" />
                                <span>{{ t('front.nav.discover') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup>
                <SidebarGroupLabel>{{
                    t('front.browse.title')
                }}</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/radio">
                                <Radio class="size-4" />
                                <span>{{ t('front.browse.stations') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem v-if="isInstallable">
                    <SidebarMenuButton @click="install">
                        <Download class="size-4" />
                        <span>{{ t('settings.pwa.install_app') }}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>

                <template v-if="isLoggedIn">
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/dashboard">
                                <LayoutDashboard class="size-4" />
                                <span>{{ t('menu.dashboard') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </template>
                <template v-else>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/login">
                                <LogIn class="size-4" />
                                <span>{{ t('front.nav.login') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child>
                            <Link href="/register">
                                <UserPlus class="size-4" />
                                <span>{{ t('front.nav.register') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </template>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>

    <div
        v-if="showIosPrompt"
        class="fixed inset-x-4 bottom-20 z-50 rounded-xl border border-border bg-background p-4 shadow-xl sm:left-auto sm:right-6 sm:max-w-sm"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <h4 class="font-semibold text-foreground">
                    {{ t('settings.pwa.ios_install_title') }}
                </h4>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ t('settings.pwa.ios_install_desc') }}
                </p>
            </div>
            <button
                type="button"
                class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-foreground"
                @click="closeIosPrompt"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>
