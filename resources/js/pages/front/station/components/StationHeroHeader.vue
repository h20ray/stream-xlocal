<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Edit,
    Headphones,
    Heart,
    Loader2,
    Music,
    Pause,
    Play,
    Users,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import AnimatedNumber from '@/components/AnimatedNumber.vue';
import StationFrequencyBadge from '@/components/StationFrequencyBadge.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { resolveStationSeedColor } from '@/lib/andoruColorSystem';
import { ANDORU_TEXT_EFFECTS } from '@/lib/andoruTextFxCatalog';
import type { StationProfile } from '../types';

const props = defineProps<{
    station: StationProfile;
    isFollowed: boolean;
    isCurrentPlaying: boolean;
    isCurrentLoading: boolean;
    activeListeners: number;
    editUrl: string | null;
}>();

const page = usePage();
const { t } = useI18n();

const emit = defineEmits<{
    (e: 'toggle-play'): void;
    (e: 'toggle-follow'): void;
    (e: 'request-click'): void;
}>();

// TEMP DEBUG: local/dev-only premium text-effect preview switcher so effects
// can be previewed without editing station settings back & forth. The preview
// is in-memory only — it never persists and never marks the station premium.
const isDebugEnv = computed(() => {
    const env = (page.props as Record<string, unknown>).appEnv;

    return env === 'local' || env === 'dev';
});

const debugEffectOptions = computed(() => {
    return [
        { id: 'none', name: t('common.none') },
        ...ANDORU_TEXT_EFFECTS.map((fx) => ({
            id: fx.id,
            name: `${fx.name} (${fx.category})`,
        })),
    ];
});

const selectedDebugEffect = ref<string>('');

const debugEffectValue = computed<string>({
    get: () => {
        return (
            selectedDebugEffect.value ||
            props.station.settings_json?.title_effect ||
            'none'
        );
    },
    set: (val: string) => {
        applyDebugEffect(val === 'none' ? '' : val);
    },
});

function applyDebugEffect(val: string): void {
    // Preview is in-memory only — never write into the station prop object.
    selectedDebugEffect.value = val;
}

// Effective title effect: the debug preview (local/dev only) wins when set;
// otherwise the station's own effect applies — and is premium-gated so a
// station whose premium has lapsed never keeps rendering the effect.
const effectiveTitleEffect = computed(() => {
    if (selectedDebugEffect.value) {
        return selectedDebugEffect.value === 'none'
            ? ''
            : selectedDebugEffect.value;
    }

    if (!props.station.is_premium) {
        return '';
    }

    const fx = props.station.settings_json?.title_effect || '';

    return fx === 'none' ? '' : fx;
});

const effectiveTitleEffectTrigger = computed(
    () => props.station.settings_json?.title_effect_trigger || 'always',
);

const isBannerLoaded = ref(false);
const isLogoLoaded = ref(false);
const bannerError = ref(false);
const logoError = ref(false);

// Reset image-load/error state when navigating between stations (component is reused).
watch(
    () => props.station.id,
    () => {
        isBannerLoaded.value = false;
        isLogoLoaded.value = false;
        bannerError.value = false;
        logoError.value = false;
        selectedDebugEffect.value = '';
    },
    { immediate: true },
);

function handleBannerError(): void {
    // Avoid a stuck skeleton + invisible image when the banner fails to load.
    isBannerLoaded.value = true;
    bannerError.value = true;
}

function handleLogoError(): void {
    isLogoLoaded.value = true;
    logoError.value = true;
}
</script>

<template>
    <header class="w-full">
        <!-- Hero Section -->
        <section class="-mx-6 -mt-6 mb-2">
            <div
                class="relative w-full"
                style="aspect-ratio: 16/9; max-height: 480px"
            >
                <!-- Banner image -->
                <Skeleton
                    v-if="station.banner_url && !bannerError && !isBannerLoaded"
                    shimmer
                    class="absolute inset-0 size-full rounded-none"
                />
                <img
                    v-if="station.banner_url && !bannerError"
                    :src="station.banner_url"
                    :alt="station.name"
                    class="size-full object-cover transition-opacity duration-300"
                    :class="!isBannerLoaded ? 'opacity-0' : 'opacity-100'"
                    @load="isBannerLoaded = true"
                    @error="handleBannerError"
                />
                <div
                    v-else
                    class="size-full bg-gradient-to-br from-muted to-muted/50"
                />

                <!-- Gradient overlay -->
                <div
                    class="absolute inset-x-0 top-0 -bottom-4 bg-gradient-to-t from-background from-20% via-background/60 to-transparent"
                />

                <!-- Content anchored to bottom of banner (DESKTOP ONLY) -->
                <div
                    class="absolute inset-x-0 bottom-0 mx-auto hidden max-w-5xl px-4 pb-5 sm:block sm:px-6"
                >
                    <!-- Logo + name row -->
                    <div class="mb-4 flex items-end gap-4">
                        <div
                            class="relative size-20 shrink-0 overflow-hidden rounded-2xl bg-card shadow-lg sm:size-28"
                        >
                            <Skeleton
                                v-if="
                                    station.logo_url &&
                                    !logoError &&
                                    !isLogoLoaded
                                "
                                shimmer
                                class="absolute inset-0 size-full rounded-none"
                            />
                            <img
                                v-if="station.logo_url && !logoError"
                                :src="station.logo_url"
                                :alt="station.name"
                                class="size-full object-cover transition-opacity duration-300"
                                :class="
                                    !isLogoLoaded ? 'opacity-0' : 'opacity-100'
                                "
                                @load="isLogoLoaded = true"
                                @error="handleLogoError"
                            />
                            <div
                                v-else
                                class="flex size-full items-center justify-center overflow-hidden"
                            >
                                <StationPlaceholderIcon />
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 pb-1">
                            <div
                                class="mb-0.5 flex flex-wrap items-center gap-2"
                            >
                                <StationFrequencyBadge
                                    :frequency="station.frequency"
                                />
                                <div
                                    v-if="station.is_verified"
                                    class="inline-flex items-center gap-1 rounded-full border border-blue-500/20 bg-blue-500/10 px-2.5 py-0.5 text-xs font-medium text-blue-600 dark:text-blue-400"
                                >
                                    <BadgeCheck class="size-3.5" />
                                    <span>{{
                                        $t('front.station.verified')
                                    }}</span>
                                </div>
                            </div>
                            <h1
                                class="-mx-3 -my-3 max-w-full overflow-visible px-3 py-3 text-xl font-bold text-foreground sm:text-3xl"
                            >
                                <AndoruTextEffect
                                    v-if="effectiveTitleEffect"
                                    :text="station.name"
                                    :effect="effectiveTitleEffect"
                                    :trigger="effectiveTitleEffectTrigger"
                                    :seed-color="
                                        resolveStationSeedColor(station)
                                    "
                                />
                                <template v-else>
                                    {{ station.name }}
                                </template>
                            </h1>
                            <p
                                v-if="station.genre"
                                class="truncate text-sm text-muted-foreground"
                            >
                                {{ station.genre
                                }}<span v-if="station.country" class="ml-1.5"
                                    >· {{ station.country }}</span
                                >
                            </p>
                            <div
                                v-if="station.listeners > 0"
                                class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Headphones class="size-3.5" />
                                {{
                                    $t('front.station.listeners', {
                                        count: station.listeners,
                                    })
                                }}
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-3">
                        <Button
                            variant="default"
                            size="lg"
                            class="min-w-[160px] justify-center gap-2"
                            :disabled="isCurrentLoading"
                            @click="emit('toggle-play')"
                        >
                            <Loader2
                                v-if="isCurrentLoading"
                                class="size-5 animate-spin"
                            />
                            <Pause
                                v-else-if="isCurrentPlaying"
                                class="size-5"
                                fill="currentColor"
                            />
                            <Play
                                v-else
                                class="size-5 translate-x-px"
                                fill="currentColor"
                            />
                            {{
                                isCurrentLoading
                                    ? $t('player.connecting')
                                    : isCurrentPlaying
                                      ? $t('player.pause')
                                      : $t('player.play')
                            }}
                        </Button>
                        <Button
                            v-if="station.supports_requests"
                            variant="outline"
                            size="lg"
                            class="gap-2 border-input bg-background/80 text-foreground shadow-xs backdrop-blur-md hover:bg-accent hover:text-accent-foreground dark:border-white/20 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                            @click.stop="emit('request-click')"
                        >
                            <Music class="size-4" />
                            {{ $t('front.station.requests') }}
                        </Button>
                        <Button
                            :variant="isFollowed ? 'default' : 'outline'"
                            size="lg"
                            class="gap-2"
                            :class="
                                !isFollowed
                                    ? 'border-input bg-background/80 text-foreground shadow-xs backdrop-blur-md hover:bg-accent hover:text-accent-foreground dark:border-white/20 dark:bg-white/10 dark:text-white dark:hover:bg-white/20'
                                    : ''
                            "
                            @click="emit('toggle-follow')"
                        >
                            <Heart
                                class="size-4"
                                :class="{ 'fill-current': isFollowed }"
                            />
                            {{
                                isFollowed
                                    ? $t('front.station.following')
                                    : $t('front.station.follow')
                            }}
                        </Button>
                        <div
                            v-if="activeListeners > 0"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-input bg-background/80 px-4 text-sm font-medium text-foreground shadow-xs backdrop-blur-md dark:border-white/20 dark:bg-white/10 dark:text-white"
                        >
                            <Users
                                class="size-4 text-muted-foreground dark:text-white/80"
                            />
                            <AnimatedNumber
                                :value="activeListeners"
                                class="font-bold text-foreground dark:text-white"
                            />
                            <span
                                class="text-muted-foreground dark:text-white/80"
                                >{{ $t('front.station.listeners_unit') }}</span
                            >
                        </div>
                        <Button
                            v-if="editUrl"
                            as-child
                            variant="secondary"
                            size="lg"
                            class="ml-auto gap-2 border border-input bg-background/80 text-foreground backdrop-blur-md hover:bg-accent dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                        >
                            <Link
                                :href="editUrl"
                                class="flex items-center gap-2"
                            >
                                <Edit class="size-4" />
                                <span>{{ $t('common.actions.edit') }}</span>
                            </Link>
                        </Button>
                        <!-- TEMP DEBUG (local/dev only): premium text-effect preview switcher -->
                        <Select v-if="isDebugEnv" v-model="debugEffectValue">
                            <SelectTrigger class="w-44">
                                <SelectValue
                                    :placeholder="
                                        $t('front.station.debug_title_effect')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in debugEffectOptions"
                                    :key="opt.id"
                                    :value="opt.id"
                                >
                                    {{ opt.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>
        </section>

        <!-- MOBILE ONLY LAYOUT (Facebook overflow style) -->
        <div class="block px-4 sm:hidden">
            <!-- Logo container overlapping the cover above -->
            <div
                class="relative z-10 mx-auto -mt-24 size-24 shrink-0 overflow-hidden rounded-2xl bg-card shadow-lg"
            >
                <Skeleton
                    v-if="station.logo_url && !logoError && !isLogoLoaded"
                    shimmer
                    class="absolute inset-0 size-full rounded-none"
                />
                <img
                    v-if="station.logo_url && !logoError"
                    :src="station.logo_url"
                    :alt="station.name"
                    class="size-full object-cover transition-opacity duration-300"
                    :class="!isLogoLoaded ? 'opacity-0' : 'opacity-100'"
                    @load="isLogoLoaded = true"
                    @error="handleLogoError"
                />
                <div v-else class="flex size-full items-center justify-center">
                    <Headphones class="size-10 text-muted-foreground/30" />
                </div>
            </div>

            <!-- Details and badges centered -->
            <div class="mt-3 text-center">
                <div class="mb-1.5 flex items-center justify-center gap-2">
                    <StationFrequencyBadge
                        v-if="station.frequency"
                        :frequency="station.frequency"
                    />
                    <div
                        v-if="station.is_verified"
                        class="inline-flex items-center gap-1 rounded-full border border-blue-500/20 bg-blue-500/10 px-2.5 py-0.5 text-xs font-medium text-blue-500 dark:text-blue-400"
                    >
                        <BadgeCheck class="size-3.5" />
                        <span>{{ $t('front.station.verified') }}</span>
                    </div>
                </div>
                <h1
                    class="-mx-3 -my-3 overflow-visible px-3 py-3 text-xl font-bold text-foreground"
                >
                    <AndoruTextEffect
                        v-if="effectiveTitleEffect"
                        :text="station.name"
                        :effect="effectiveTitleEffect"
                        :trigger="effectiveTitleEffectTrigger"
                        :seed-color="resolveStationSeedColor(station)"
                    />
                    <template v-else>
                        {{ station.name }}
                    </template>
                </h1>
                <p
                    v-if="station.genre"
                    class="mt-1 truncate text-sm text-muted-foreground"
                >
                    {{ station.genre
                    }}<span v-if="station.country" class="ml-1.5"
                        >· {{ station.country }}</span
                    >
                </p>
                <div
                    v-if="station.listeners > 0"
                    class="mt-1.5 flex items-center justify-center gap-1 text-xs text-muted-foreground"
                >
                    <Headphones class="size-3.5" />
                    <span>{{
                        $t('front.station.listeners', {
                            count: station.listeners,
                        })
                    }}</span>
                </div>
            </div>

            <!-- Actions centered -->
            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                <Button
                    variant="default"
                    size="lg"
                    class="min-w-[160px] flex-1 justify-center gap-2"
                    :disabled="isCurrentLoading"
                    @click="emit('toggle-play')"
                >
                    <Loader2
                        v-if="isCurrentLoading"
                        class="size-5 animate-spin"
                    />
                    <Pause
                        v-else-if="isCurrentPlaying"
                        class="size-5"
                        fill="currentColor"
                    />
                    <Play
                        v-else
                        class="size-5 translate-x-px"
                        fill="currentColor"
                    />
                    {{
                        isCurrentLoading
                            ? $t('player.connecting')
                            : isCurrentPlaying
                              ? $t('player.pause')
                              : $t('player.play')
                    }}
                </Button>
                <Button
                    v-if="station.supports_requests"
                    variant="outline"
                    size="lg"
                    class="min-w-[120px] flex-1 gap-2"
                    @click.stop="emit('request-click')"
                >
                    <Music class="size-4" />
                    {{ $t('front.station.requests') }}
                </Button>
                <Button
                    :variant="isFollowed ? 'default' : 'outline'"
                    size="lg"
                    class="min-w-[120px] flex-1 gap-2"
                    @click="emit('toggle-follow')"
                >
                    <Heart
                        class="size-4"
                        :class="{ 'fill-current': isFollowed }"
                    />
                    {{
                        isFollowed
                            ? $t('front.station.following')
                            : $t('front.station.follow')
                    }}
                </Button>
                <div
                    v-if="activeListeners > 0"
                    class="inline-flex h-10 min-w-[120px] flex-1 items-center justify-center gap-2 rounded-md border bg-background px-4 text-sm font-medium shadow-xs dark:border-input dark:bg-input/30"
                >
                    <Users class="size-4 text-muted-foreground" />
                    <AnimatedNumber
                        :value="activeListeners"
                        class="font-bold text-foreground"
                    />
                    <span class="text-muted-foreground">{{
                        $t('front.station.listeners_unit')
                    }}</span>
                </div>
                <Button
                    v-if="editUrl"
                    as-child
                    variant="secondary"
                    size="lg"
                    class="min-w-[120px] flex-1 gap-2"
                >
                    <Link
                        :href="editUrl"
                        class="flex items-center justify-center gap-2"
                    >
                        <Edit class="size-4" />
                        <span>{{ $t('common.actions.edit') }}</span>
                    </Link>
                </Button>
            </div>
        </div>
    </header>
</template>
