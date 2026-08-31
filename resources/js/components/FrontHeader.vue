<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Monitor, Moon, Search, Sun } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import FrontSearchModal from '@/components/front/search/FrontSearchModal.vue';
import PokeCoinIcon from '@/components/pokemon/PokeCoinIcon.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useFrontSearch } from '@/composables/front/useFrontSearch';
import { useClaimDailyCoins } from '@/composables/ptcg/useClaimDailyCoins';
import { useAppearance } from '@/composables/useAppearance';
import { useInitials } from '@/composables/useInitials';
import { useProfile } from '@/composables/useProfile';
import { ptcgRoutePrefix, ptcgRoutes } from '@/lib/ptcg/routes';
import type { Appearance } from '@/types';

const page = usePage();
const { t } = useI18n();
const { appearance, updateAppearance } = useAppearance();
const { getInitials } = useInitials();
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
        /(Mac|iPhone|iPod|iPad)/i.test(
            navigator.userAgent || navigator.platform,
        );
    window.addEventListener('keydown', handleGlobalKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 rounded-t-xl border-b border-sidebar-border/70 bg-background/95 px-3 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 sm:px-6"
    >
        <div class="flex shrink-0 items-center gap-1 sm:gap-2">
            <SidebarTrigger v-if="!hideSidebarToggle" class="-ml-1" />
        </div>

        <!-- Global Search Trigger (KBD Driven) -->
        <div class="mx-1.5 flex max-w-md min-w-0 flex-1 items-center sm:mx-4">
            <button
                type="button"
                class="group relative flex h-9 w-full min-w-0 cursor-pointer items-center justify-between rounded-full border border-input/60 bg-muted/40 px-3 text-xs font-medium text-muted-foreground shadow-2xs backdrop-blur-xs transition-all duration-150 hover:border-border hover:bg-muted/80 hover:text-foreground focus:ring-2 focus:ring-primary/20 focus:outline-hidden sm:px-3.5"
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
                    <span v-else class="text-[10px] leading-none tracking-tight"
                        >Ctrl</span
                    >
                    <span class="text-[10px] leading-none">K</span>
                </kbd>
            </button>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <!-- Daily claim bonus button (if available on PTCG) -->
            <template v-if="isPtcgPage && isLoggedIn && auth?.user">
                <button
                    v-if="auth?.user?.can_claim_daily"
                    class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border border-yellow-300/80 bg-gradient-to-r from-amber-500 to-yellow-400 px-2.5 text-[11px] font-black tracking-wider text-amber-950 uppercase shadow-[0_0_12px_rgba(245,158,11,0.35)] transition-transform hover:from-amber-400 hover:to-yellow-300 active:scale-95 disabled:pointer-events-none disabled:opacity-50 sm:px-3 sm:text-xs"
                    :disabled="isClaiming"
                    @click="claimDailyCoins"
                >
                    <PokeCoinIcon size="sm" />
                    <span>{{ $t('rewards.hub.daily_claim_button') }}</span>
                </button>
                <div
                    v-if="claimSuccessMessage"
                    class="animate-fade-in text-xs font-bold text-emerald-400"
                >
                    {{ claimSuccessMessage }}
                </div>
            </template>

            <!-- Unified User Stats Capsule (Coins + Level Profile) -->
            <div
                v-if="isLoggedIn"
                class="inline-flex h-8 shrink-0 items-center rounded-full border border-border/80 bg-background/60 shadow-2xs backdrop-blur-md transition-colors"
            >
                <!-- Coin Segment (Only on PTCG page) -->
                <Link
                    v-if="isPtcgPage && auth?.user"
                    :href="ptcgRoutes.packs()"
                    class="inline-flex h-full items-center gap-1.5 rounded-l-full border-r border-border/60 px-2 text-xs font-bold text-amber-400 transition-colors hover:bg-accent/60 hover:text-amber-300 sm:px-2.5"
                    :title="$t('rewards.hub.coins_balance')"
                >
                    <PokeCoinIcon size="sm" />
                    <span>{{ profile?.coins ?? auth?.user?.coins ?? 0 }}</span>
                </Link>

                <!-- Profile & Level Segment -->
                <Link
                    v-if="profile"
                    :href="profile.profile_url"
                    :title="$t('profile.nav.my_profile')"
                    class="inline-flex h-full items-center gap-1.5 py-0 pr-2.5 pl-1.5 text-xs font-semibold transition-colors hover:bg-accent/60 sm:pr-3"
                    :class="
                        isPtcgPage && auth?.user
                            ? 'rounded-r-full'
                            : 'rounded-full'
                    "
                >
                    <Avatar
                        class="size-5 shrink-0 overflow-hidden rounded-full ring-1 ring-border/40"
                    >
                        <AvatarImage
                            v-if="profile.avatar_url"
                            :src="profile.avatar_url"
                            :alt="$t('profile.nav.my_profile')"
                        />
                        <AvatarFallback
                            class="text-[9px] font-bold text-black dark:text-white"
                        >
                            {{ getInitials(page.props.auth.user?.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <span class="text-[11px] sm:text-xs">
                        {{
                            $t('profile.header.level_label', {
                                level: profile.level,
                            })
                        }}
                    </span>
                </Link>
            </div>

            <Button
                variant="ghost"
                size="icon"
                class="size-8 shrink-0 sm:size-9"
                :title="themeLabel"
                @click="toggleTheme"
            >
                <component :is="themeIcon" class="size-4" />
            </Button>

            <Button
                variant="ghost"
                size="icon"
                class="hidden size-8 shrink-0 sm:inline-flex sm:size-9"
                as-child
            >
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
