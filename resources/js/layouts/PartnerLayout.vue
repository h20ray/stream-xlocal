<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Image,
    LayoutDashboard,
    Menu,
    Palette,
    Search,
    Users,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import DashboardFloatingPlayer from '@/components/DashboardFloatingPlayer.vue';
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import OfflineBanner from '@/components/OfflineBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import PartnerNewsNav from '@/layouts/partner/PartnerNewsNav.vue';

const { t } = useI18n();
const page = usePage();

const station = computed(() => {
    return (page.props as Record<string, unknown>).station as {
        name: string;
        logo_url: string | null;
    } | null;
});

// Radio management pages need the radio-manager role; newsroom-only members
// (reporters) see just the "Berita" section.
const canManageRadio = computed(
    () =>
        (page.props.auth?.can as { radio?: { manage?: boolean } } | null)?.radio
            ?.manage ?? false,
);

const isSidebarOpen = ref(false);

const navItems = computed(() => {
    if (!canManageRadio.value) {
        return [];
    }

    return radioNavItems.value;
});

const radioNavItems = computed(() => [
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
]);

function isActive(href: string): boolean {
    const currentUrl = page.url;

    if (href === '/partner') {
        return currentUrl === '/partner';
    }

    return currentUrl.startsWith(href);
}
</script>

<template>
    <div class="flex min-h-screen bg-gray-950">
        <ImpersonationBanner />
        <!-- Mobile backdrop -->
        <div
            v-if="isSidebarOpen"
            class="fixed inset-0 z-30 bg-black/60 lg:hidden"
            aria-hidden="true"
            @click="isSidebarOpen = false"
        />

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 w-72 overflow-y-auto border-r border-white/5 bg-gray-950 transition-transform lg:z-30 lg:w-64 lg:bg-gray-950/80 lg:backdrop-blur-xl"
            :class="
                isSidebarOpen
                    ? 'translate-x-0'
                    : '-translate-x-full lg:translate-x-0'
            "
        >
            <div class="flex h-full flex-col">
                <!-- Sidebar Header -->
                <div
                    class="flex h-16 items-center gap-3 border-b border-white/5 px-6"
                >
                    <AppLogoIcon class="size-8 shrink-0 text-zinc-100" />
                    <span class="truncate text-sm font-semibold text-white">
                        {{ station?.name ?? $t('menu.platform') }}
                    </span>
                    <button
                        type="button"
                        class="ml-auto flex size-10 items-center justify-center rounded-lg text-white/70 hover:bg-white/10 lg:hidden"
                        :aria-label="$t('news_admin.nav.close_menu')"
                        @click="isSidebarOpen = false"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 space-y-1 px-3 py-4">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
                        @click="isSidebarOpen = false"
                        :class="
                            isActive(item.href)
                                ? 'bg-purple-500/10 text-purple-400'
                                : 'text-white/60 hover:bg-white/5 hover:text-white'
                        "
                    >
                        <component :is="item.icon" class="size-4 shrink-0" />
                        {{ item.title }}
                    </Link>

                    <PartnerNewsNav @navigate="isSidebarOpen = false" />
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <OfflineBanner />
            <!-- Header -->
            <header
                class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-white/5 bg-gray-950/80 px-4 backdrop-blur-xl lg:px-8"
            >
                <button
                    type="button"
                    class="flex size-11 items-center justify-center rounded-lg text-white/80 hover:bg-white/10 lg:hidden"
                    :aria-label="$t('news_admin.nav.open_menu')"
                    :aria-expanded="isSidebarOpen"
                    @click="isSidebarOpen = true"
                >
                    <Menu class="size-6" />
                </button>
                <h1 class="truncate text-lg font-semibold text-white">
                    {{ station?.name ?? $t('menu.platform') }}
                </h1>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>

        <DashboardFloatingPlayer />
        <Toaster />
    </div>
</template>
