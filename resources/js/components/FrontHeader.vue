<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Monitor, Moon, Sun, Zap } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import NavLogoDropdown from '@/components/NavLogoDropdown.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

const page = usePage();
const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();

const isLoggedIn = computed(() => !!page.props.auth?.user);
const isRewardPluginEnabled = computed(
    () =>
        (page.props.siteSettings as { reward_plugin_enabled?: boolean })
            ?.reward_plugin_enabled ?? false,
);

type Props = {
    hideSidebarToggle?: boolean;
};

withDefaults(defineProps<Props>(), {
    hideSidebarToggle: false,
});

const themeIcon = computed(() => {
    const icons: Record<Appearance, typeof Sun> = {
        light: Sun,
        dark: Moon,
        system: Monitor,
    };

    return icons[appearance.value];
});

const nextTheme = computed((): Appearance => {
    const cycle: Appearance[] = ['light', 'dark'];
    const idx = cycle.indexOf(appearance.value);

    if (idx === -1) {
        return 'light';
    }

    return cycle[(idx + 1) % cycle.length];
});

const themeLabel = computed(() => {
    const labels: Record<Appearance, string> = {
        light: 'front.theme.switch_to_light',
        dark: 'front.theme.switch_to_dark',
        system: 'front.theme.switch_to_system',
    };

    return `${t(labels[nextTheme.value])}`;
});

function toggleTheme(): void {
    updateAppearance(nextTheme.value);
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 rounded-t-xl border-b border-sidebar-border/70 bg-background/95 px-6 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex flex-1 items-center gap-2">
            <SidebarTrigger v-if="!hideSidebarToggle" class="-ml-1" />
            <!-- When the sidebar is hidden (premium PWA standalone) the logo
                 dropdown is the only in-app navigation, so show it in the header. -->
            <NavLogoDropdown v-else />
        </div>

        <template v-if="isLoggedIn && isRewardPluginEnabled">
            <Link href="/rewards">
                <Badge
                    variant="outline"
                    class="cursor-pointer gap-1 px-3 py-1 transition-colors hover:bg-accent"
                >
                    <Zap class="size-3.5 fill-amber-500 text-amber-500" />
                    <span class="text-xs font-semibold">{{
                        $t('rewards.nav.my_rewards')
                    }}</span>
                </Badge>
            </Link>
        </template>

        <Button
            variant="ghost"
            size="icon"
            :title="themeLabel"
            @click="toggleTheme"
        >
            <component :is="themeIcon" class="size-4" />
        </Button>

        <Button variant="ghost" size="icon" as-child>
            <Link href="/">
                <Home class="size-4" />
                <span class="sr-only">{{ $t('front.nav.home') }}</span>
            </Link>
        </Button>
    </header>
</template>
