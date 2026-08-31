<script setup lang="ts">
import { Check, Download, Globe, Monitor, Moon, Sun } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useAppearance } from '@/composables/useAppearance';
import { usePwaInstall } from '@/composables/usePwaInstall';
import { i18n, setLocale, SUPPORTED_LOCALES } from '@/lib/i18n';
import type { Locale } from '@/lib/i18n';

const { appearance, updateAppearance } = useAppearance();
const { isInstallable, install } = usePwaInstall();
const { t } = useI18n();

const localeLabels: Record<Locale, string> = {
    en: 'English',
    id: 'Bahasa Indonesia',
};

const currentLocale = computed(() => i18n.global.locale.value as Locale);

function switchTo(locale: Locale) {
    setLocale(locale);
}

const themeIcon = computed(() => {
    if (appearance.value === 'dark') {
        return Moon;
    }

    if (appearance.value === 'light') {
        return Sun;
    }

    return Monitor;
});

const themeLabel = computed(() => {
    if (appearance.value === 'dark') {
        return t('settings.appearance.dark');
    }

    if (appearance.value === 'light') {
        return t('settings.appearance.light');
    }

    return t('settings.appearance.system');
});

const themeOptions = computed(() => [
    {
        value: 'light' as const,
        Icon: Sun,
        label: t('settings.appearance.light'),
    },
    {
        value: 'dark' as const,
        Icon: Moon,
        label: t('settings.appearance.dark'),
    },
    /*
    {
        value: 'system' as const,
        Icon: Monitor,
        label: t('settings.appearance.system'),
    },
    */
]);
</script>

<template>
    <SidebarGroup class="group-data-[collapsible=icon]:p-0">
        <SidebarGroupContent>
            <SidebarMenu>
                <!-- PWA Install option (when installable) -->
                <SidebarMenuItem v-if="isInstallable">
                    <SidebarMenuButton
                        :tooltip="$t('settings.pwa.install_app')"
                        @click="install"
                    >
                        <Download />
                        <span>{{ $t('settings.pwa.install_app') }}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>

                <!-- Theme switcher -->
                <SidebarMenuItem>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <SidebarMenuButton :tooltip="themeLabel">
                                <component :is="themeIcon" />
                                <span>{{ themeLabel }}</span>
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            side="top"
                            align="center"
                            class="min-w-[--reka-dropdown-menu-trigger-width]"
                        >
                            <DropdownMenuItem
                                v-for="option in themeOptions"
                                :key="option.value"
                                :class="
                                    appearance === option.value
                                        ? 'font-medium'
                                        : ''
                                "
                                @click="updateAppearance(option.value, $event)"
                            >
                                <component :is="option.Icon" class="size-4" />
                                <span>{{ option.label }}</span>
                                <Check
                                    v-if="appearance === option.value"
                                    class="ml-auto size-4"
                                />
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </SidebarMenuItem>

                <!-- Locale switcher -->
                <SidebarMenuItem>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <SidebarMenuButton :tooltip="$t('menu.language')">
                                <Globe />
                                <span>{{ localeLabels[currentLocale] }}</span>
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            side="top"
                            align="center"
                            class="min-w-[--reka-dropdown-menu-trigger-width]"
                        >
                            <DropdownMenuItem
                                v-for="locale in SUPPORTED_LOCALES"
                                :key="locale"
                                :class="
                                    currentLocale === locale
                                        ? 'font-medium'
                                        : ''
                                "
                                @click="switchTo(locale)"
                            >
                                <span>{{ localeLabels[locale] }}</span>
                                <Check
                                    v-if="currentLocale === locale"
                                    class="ml-auto size-4"
                                />
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroupContent>
    </SidebarGroup>
</template>
