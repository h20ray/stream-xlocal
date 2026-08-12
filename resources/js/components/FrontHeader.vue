<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Monitor, Moon, Sun, Zap } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/composables/useAppearance';
import { useProfile } from '@/composables/useProfile';
import type { Appearance } from '@/types';

const page = usePage();
const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();
const { profile } = useProfile();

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

        <template v-if="isLoggedIn && profile">
            <Link
                :href="profile.profile_url"
                :title="$t('profile.nav.my_profile')"
            >
                <Badge
                    variant="outline"
                    class="cursor-pointer gap-1.5 px-2.5 py-1 transition-colors hover:bg-accent"
                >
                    <Avatar class="size-5 overflow-hidden rounded-full">
                        <AvatarImage
                            v-if="profile.avatar_url"
                            :src="profile.avatar_url"
                            :alt="$t('profile.nav.my_profile')"
                        />
                        <AvatarFallback class="text-[10px]">
                            {{ profile.level }}
                        </AvatarFallback>
                    </Avatar>
                    <span class="text-xs font-semibold">
                        {{
                            $t('profile.header.level_label', {
                                level: profile.level,
                            })
                        }}
                    </span>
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
