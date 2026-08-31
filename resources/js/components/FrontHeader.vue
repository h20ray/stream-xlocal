<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Monitor, Moon, Search, Sun } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import FrontSearchModal from '@/components/front/search/FrontSearchModal.vue';
import PokeCoinIcon from '@/components/pokemon/PokeCoinIcon.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useFrontSearch } from '@/composables/front/useFrontSearch';
import { useClaimDailyCoins } from '@/composables/ptcg/useClaimDailyCoins';
import { useAppearance } from '@/composables/useAppearance';
import { useProfile } from '@/composables/useProfile';
import { ptcgRoutePrefix } from '@/lib/ptcg/routes';
import type { Appearance } from '@/types';

const page = usePage();
const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();
const { profile } = useProfile();
const { auth, isClaiming, claimSuccessMessage, claimDailyCoins } =
    useClaimDailyCoins();
const { openSearch, isOpen: isSearchOpen } = useFrontSearch();

const isMac = ref(false);

const isLoggedIn = computed(() => !!page.props.auth?.user);
// Use the host-shared route prefix instead of hardcoding /ptcg
const isPtcgPage = computed(() => page.url.startsWith(`/${ptcgRoutePrefix()}`));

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

function toggleTheme(event?: MouseEvent): void {
    updateAppearance(nextTheme.value, event);
}

function handleGlobalKeydown(e: KeyboardEvent): void {
    // The search modal owns keyboard handling while it's open.
    if (isSearchOpen.value) {
        return;
    }

    const target = e.target as HTMLElement | null;
    const isInput =
        target &&
        (target.tagName === 'INPUT' ||
            target.tagName === 'TEXTAREA' ||
            target.isContentEditable);

    // Don't hijack Cmd/Ctrl+K while the user is typing in a field.
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k' && !isInput) {
        e.preventDefault();
        openSearch();
    } else if (e.key === '/' && !isInput) {
        e.preventDefault();
        openSearch();
    }
}

onMounted(() => {
    isMac.value =
        typeof navigator !== 'undefined' &&
        /(Mac|iPhone|iPod|iPad)/i.test(navigator.userAgent || navigator.platform);
    window.addEventListener('keydown', handleGlobalKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 rounded-t-xl border-b border-sidebar-border/70 bg-background/95 px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 sm:px-6"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger v-if="!hideSidebarToggle" class="-ml-1" />
        </div>

        <!-- Global Search Trigger (KBD Driven) -->
        <div class="mx-2 flex max-w-md flex-1 items-center sm:mx-4">
            <button
                type="button"
                class="group relative flex h-9 w-full cursor-pointer items-center justify-between rounded-full border border-input/60 bg-muted/40 px-3.5 text-xs font-medium text-muted-foreground shadow-2xs backdrop-blur-xs transition-all duration-150 hover:border-border hover:bg-muted/80 hover:text-foreground focus:ring-2 focus:ring-primary/20 focus:outline-hidden"
                @click="openSearch()"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <Search
                        class="size-4 shrink-0 opacity-70 transition-opacity group-hover:text-primary group-hover:opacity-100"
                    />
                    <span class="truncate">{{
                        $t('front.search.header_placeholder')
                    }}</span>
                </div>
                <kbd
                    class="pointer-events-none hidden h-5 shrink-0 items-center gap-1 rounded border border-border/80 bg-background/80 px-1.5 font-mono text-[10px] font-medium text-muted-foreground shadow-2xs select-none sm:inline-flex"
                >
                    <span v-if="isMac" class="text-xs leading-none">⌘</span>
                    <span v-else class="text-[10px] leading-none tracking-tight">Ctrl</span>
                    <span class="text-[10px] leading-none">K</span>
                </kbd>
            </button>
        </div>

        <div class="flex items-center gap-2">
            <template v-if="isPtcgPage && isLoggedIn && auth?.user">
                <div
                    class="flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-xs font-extrabold text-amber-300 shadow-sm select-none sm:gap-1.5 sm:px-3 sm:py-1.5"
                >
                    <PokeCoinIcon size="xs" />
                    <span>{{ auth?.user?.coins ?? 0 }}</span>
                </div>

                <button
                    v-if="auth?.user?.can_claim_daily"
                    class="inline-flex animate-pulse items-center gap-1 rounded-full border border-yellow-200 bg-gradient-to-r from-amber-500 to-yellow-400 px-2.5 py-1 text-[11px] font-black tracking-wider text-amber-950 uppercase shadow-[0_0_12px_rgba(245,158,11,0.5)] transition-transform hover:from-amber-400 hover:to-yellow-300 active:scale-95 sm:gap-1.5 sm:px-3 sm:py-1.5 sm:text-xs"
                    :disabled="isClaiming"
                    @click="claimDailyCoins"
                >
                    <PokeCoinIcon size="xs" />
                    <span>{{ $t('rewards.hub.daily_claim_button') }}</span>
                </button>
                <div
                    v-if="claimSuccessMessage"
                    class="animate-fade-in text-xs font-bold text-emerald-400"
                >
                    {{ claimSuccessMessage }}
                </div>
            </template>

            <template v-if="isLoggedIn && profile">
                <Link
                    :href="profile.profile_url"
                    :title="$t('profile.nav.my_profile')"
                >
                    <Badge
                        variant="outline"
                        class="cursor-pointer gap-1.5 border-primary/30 bg-background/50 py-1 pr-3 pl-1 backdrop-blur-md transition-colors hover:bg-accent"
                    >
                        <Avatar class="size-6 overflow-hidden rounded-full">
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
        </div>

        <!-- Global Search Dialog Modal -->
        <FrontSearchModal />
    </header>
</template>
