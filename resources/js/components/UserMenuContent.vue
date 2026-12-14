<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Check,
    Globe,
    LayoutDashboard,
    LogOut,
    Monitor,
    Moon,
    Newspaper,
    Settings,
    Star,
    Sun,
    UserRound,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { useAppearance } from '@/composables/useAppearance';
import { useProfile } from '@/composables/useProfile';
import { i18n, setLocale, SUPPORTED_LOCALES } from '@/lib/i18n';
import type { Locale } from '@/lib/i18n';
import { logout } from '@/routes';
import { overview as partnerOverview } from '@/routes/partner';
import { home as newsroomHome } from '@/routes/partner/news';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const page = usePage();
const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();

const isRewardPluginEnabled = computed(
    () =>
        (page.props.siteSettings as { reward_plugin_enabled?: boolean })
            ?.reward_plugin_enabled ?? false,
);

const { profile, profileUrl } = useProfile();

const canOpenPartner = computed(() => Boolean(page.props.auth?.can?.partner));

// Shared by NewsServiceProvider: newsrooms this user can write for.
const hasNewsroom = computed(
    () =>
        ((page.props.newsroomStations as unknown[] | undefined) ?? []).length >
        0,
);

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
]);

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                :href="profileUrl"
                :prefetch="profile ? true : false"
            >
                <UserRound class="mr-2 h-4 w-4" />
                {{ $t('profile.nav.my_profile') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="isRewardPluginEnabled" :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                href="/rewards"
                prefetch
            >
                <Star class="mr-2 h-4 w-4" />
                {{ $t('rewards.nav.my_rewards') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="canOpenPartner" :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                :href="partnerOverview()"
            >
                <LayoutDashboard class="mr-2 h-4 w-4" />
                {{ $t('partner.nav.dashboard') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="hasNewsroom" :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                :href="newsroomHome()"
            >
                <Newspaper class="mr-2 h-4 w-4" />
                {{ $t('news_admin.nav.menu_link') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                :href="edit()"
                prefetch
            >
                <Settings class="mr-2 h-4 w-4" />
                {{ $t('menu.settings') }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <!-- Theme Submenu -->
        <DropdownMenuSub>
            <DropdownMenuSubTrigger class="cursor-pointer">
                <component :is="themeIcon" class="mr-2 h-4 w-4" />
                <span>{{ $t('menu.theme') }}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent class="min-w-36">
                <DropdownMenuItem
                    v-for="option in themeOptions"
                    :key="option.value"
                    :class="appearance === option.value ? 'font-medium' : ''"
                    class="cursor-pointer"
                    @click="updateAppearance(option.value, $event)"
                >
                    <component :is="option.Icon" class="mr-2 h-4 w-4" />
                    <span>{{ option.label }}</span>
                    <Check
                        v-if="appearance === option.value"
                        class="ml-auto h-4 w-4"
                    />
                </DropdownMenuItem>
            </DropdownMenuSubContent>
        </DropdownMenuSub>

        <!-- Language Submenu -->
        <DropdownMenuSub>
            <DropdownMenuSubTrigger class="cursor-pointer">
                <Globe class="mr-2 h-4 w-4" />
                <span>{{ $t('menu.language') }}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent class="min-w-40">
                <DropdownMenuItem
                    v-for="locale in SUPPORTED_LOCALES"
                    :key="locale"
                    :class="currentLocale === locale ? 'font-medium' : ''"
                    class="cursor-pointer"
                    @click="switchTo(locale)"
                >
                    <span>{{ localeLabels[locale] }}</span>
                    <Check
                        v-if="currentLocale === locale"
                        class="ml-auto h-4 w-4"
                    />
                </DropdownMenuItem>
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="flex w-full cursor-pointer items-center"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            {{ $t('auth.logout') }}
        </Link>
    </DropdownMenuItem>
</template>
