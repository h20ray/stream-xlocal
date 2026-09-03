<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Compass,
    Home,
    Layers,
    LogIn,
    PackageOpen,
    Radio,
    Star,
    TrendingUp,
    UserPlus,
    UserRound,
    X,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import NavLogoDropdown from '@/components/NavLogoDropdown.vue';
import NavUser from '@/components/NavUser.vue';
import SidebarTools from '@/components/SidebarTools.vue';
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
import { useProfile } from '@/composables/useProfile';
import { usePwaInstall } from '@/composables/usePwaInstall';

const page = usePage();
const { t } = useI18n();
const { showIosPrompt, closeIosPrompt } = usePwaInstall();
const { profileUrl } = useProfile();

const isLoggedIn = computed(() => !!page.props.auth?.user);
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
            <SidebarGroup>
                <SidebarGroupLabel>{{ t('menu.platform') }}</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.nav.home')"
                        >
                            <Link href="/">
                                <Home class="size-4" />
                                <span>{{ t('front.nav.home') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.nav.discover')"
                        >
                            <Link href="/discover">
                                <Compass class="size-4" />
                                <span>{{ t('front.nav.discover') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.browse.stations')"
                        >
                            <Link href="/radio">
                                <Radio class="size-4" />
                                <span>{{ t('front.browse.stations') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="isTopChartEnabled">
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.nav.top_chart')"
                        >
                            <Link href="/top-chart">
                                <TrendingUp class="size-4" />
                                <span>{{ t('front.nav.top_chart') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="isLoggedIn && isRewardPluginEnabled">
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('rewards.nav.my_rewards')"
                        >
                            <Link href="/rewards">
                                <Star class="size-4" />
                                <span>{{ t('rewards.nav.my_rewards') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="isLoggedIn">
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('profile.nav.my_profile')"
                        >
                            <Link :href="profileUrl">
                                <UserRound class="size-4" />
                                <span>{{ t('profile.nav.my_profile') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup v-if="isLoggedIn && isPtcgPluginEnabled">
                <SidebarGroupLabel>{{ t('ptcg.nav.title') }}</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('ptcg.nav.binder')"
                        >
                            <Link href="/ptcg/binder">
                                <Layers class="size-4" />
                                <span>{{ t('ptcg.nav.binder') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('ptcg.nav.pack_shop')"
                        >
                            <Link href="/ptcg/packs">
                                <PackageOpen class="size-4" />
                                <span>{{ t('ptcg.nav.pack_shop') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarTools />
            <div
                class="flex items-center justify-center gap-2 px-2 py-1 text-[11px] text-muted-foreground group-data-[collapsible=icon]:hidden"
            >
                <Link
                    href="/privacy"
                    class="transition-colors hover:text-foreground hover:underline"
                >
                    {{ t('front.footer.privacy') }}
                </Link>
                <span>&bull;</span>
                <Link
                    href="/terms"
                    class="transition-colors hover:text-foreground hover:underline"
                >
                    {{ t('front.footer.terms') }}
                </Link>
            </div>
            <template v-if="isLoggedIn">
                <NavUser />
            </template>
            <template v-else>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.nav.login')"
                        >
                            <Link href="/login">
                                <LogIn class="size-4" />
                                <span>{{ t('front.nav.login') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :tooltip="t('front.nav.register')"
                        >
                            <Link href="/register">
                                <UserPlus class="size-4" />
                                <span>{{ t('front.nav.register') }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </template>
        </SidebarFooter>
    </Sidebar>

    <div
        v-if="showIosPrompt"
        class="fixed inset-x-4 bottom-20 z-50 rounded-xl border border-border bg-background p-4 shadow-xl sm:right-6 sm:left-auto sm:max-w-sm"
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
