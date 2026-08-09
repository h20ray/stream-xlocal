<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Home, Monitor, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import NavLogoDropdown from '@/components/NavLogoDropdown.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();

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
