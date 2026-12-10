<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import BannerSliderSkeleton from '@/components/skeleton/BannerSliderSkeleton.vue';
import { Button } from '@/components/ui/button';
import {
    click as clickBannerRoute,
    index as bannersIndexRoute,
} from '@/routes/api/banner';

const { t } = useI18n();

interface Banner {
    id: number;
    image_url: string;
    alt_text: string | null;
    link_url: string | null;
    link_target: string;
    placement: string[];
}

const props = withDefaults(
    defineProps<{
        /** Which page this slider is on — used for fetching and click tracking. */
        page: 'home' | 'discover';
        /** Autoplay interval in milliseconds. */
        autoplayIntervalMs?: number;
        /** Transition style. */
        transition?: 'fade' | 'slide';
        /** Show dot indicators. */
        showIndicators?: boolean;
        /** Show prev/next arrows. */
        showArrows?: boolean;
    }>(),
    {
        autoplayIntervalMs: 5000,
        transition: 'fade',
        showIndicators: true,
        showArrows: true,
    },
);

const banners = ref<Banner[]>([]);
const currentIndex = ref(0);
const isLoading = ref(true);
const isPaused = ref(false);
const isTransitioning = ref(false);
let autoplayTimer: ReturnType<typeof setInterval> | null = null;
let transitionTimer: ReturnType<typeof setTimeout> | null = null;
let fetchController: AbortController | null = null;

// ── Data loading ────────────────────────────────────────────────────────────

async function loadBanners(): Promise<void> {
    fetchController = new AbortController();

    try {
        const res = await fetch(
            bannersIndexRoute.url({ query: { page: props.page } }),
            {
                headers: { Accept: 'application/json' },
                signal: fetchController.signal,
            },
        );

        if (!res.ok) {
            return;
        }

        const json = await res.json();
        banners.value = json.data ?? [];
    } catch {
        // silently degrade to fallback (including abort)
    } finally {
        isLoading.value = false;
    }
}

// ── Autoplay ─────────────────────────────────────────────────────────────────

function startAutoplay(): void {
    if (banners.value.length <= 1) {
        return;
    }

    stopAutoplay();
    autoplayTimer = setInterval(() => {
        if (!isPaused.value) {
            goToNext();
        }
    }, props.autoplayIntervalMs);
}

function stopAutoplay(): void {
    if (autoplayTimer !== null) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
    }
}

// ── Navigation ────────────────────────────────────────────────────────────────

function goTo(index: number): void {
    if (isTransitioning.value || index === currentIndex.value) {
        return;
    }

    isTransitioning.value = true;
    currentIndex.value = index;

    if (transitionTimer !== null) {
        clearTimeout(transitionTimer);
    }

    transitionTimer = setTimeout(() => {
        isTransitioning.value = false;
        transitionTimer = null;
    }, 400);
}

function goToNext(): void {
    goTo((currentIndex.value + 1) % banners.value.length);
}

function goToPrev(): void {
    goTo(
        (currentIndex.value - 1 + banners.value.length) % banners.value.length,
    );
}

// ── Click tracking ────────────────────────────────────────────────────────────

function trackClick(banner: Banner): void {
    if (typeof navigator === 'undefined' || !navigator.sendBeacon) {
        // Fallback to fetch for environments without sendBeacon
        const formData = new FormData();
        formData.append('page', props.page);

        fetch(clickBannerRoute.url(banner.id), {
            method: 'POST',
            body: formData,
        }).catch(() => {});

        return;
    }

    const formData = new FormData();
    formData.append('page', props.page);

    try {
        navigator.sendBeacon(clickBannerRoute.url(banner.id), formData);
    } catch {
        // non-critical — don't throw
    }
}

function handleBannerClick(banner: Banner): void {
    if (banner.link_url) {
        trackClick(banner);
    }
}

// ── Lifecycle ─────────────────────────────────────────────────────────────────

onMounted(async () => {
    await loadBanners();
    startAutoplay();
});

onBeforeUnmount(() => {
    stopAutoplay();

    if (transitionTimer !== null) {
        clearTimeout(transitionTimer);
        transitionTimer = null;
    }

    if (fetchController !== null) {
        fetchController.abort();
        fetchController = null;
    }
});

watch(
    () => banners.value.length,
    () => {
        startAutoplay();
    },
);
</script>

<template>
    <!-- Loading skeleton -->
    <BannerSliderSkeleton v-if="isLoading" />

    <!-- Active banners slider -->
    <div
        v-else-if="banners.length > 0"
        class="group relative aspect-[928/252] w-full overflow-hidden rounded-xl border border-border"
        @mouseenter="isPaused = true"
        @mouseleave="isPaused = false"
    >
        <!-- Slides -->
        <template v-if="transition === 'fade'">
            <div
                v-for="(banner, index) in banners"
                :key="banner.id"
                class="absolute inset-0 transition-opacity duration-500"
                :class="{
                    'z-10 opacity-100': index === currentIndex,
                    'z-0 opacity-0': index !== currentIndex,
                }"
            >
                <component
                    :is="banner.link_url ? 'a' : 'div'"
                    :href="banner.link_url ?? undefined"
                    :target="banner.link_url ? banner.link_target : undefined"
                    :rel="
                        banner.link_target === '_blank'
                            ? 'noopener noreferrer'
                            : undefined
                    "
                    class="block size-full"
                    :class="{ 'cursor-pointer': !!banner.link_url }"
                    @click="handleBannerClick(banner)"
                >
                    <img
                        :src="banner.image_url"
                        :alt="banner.alt_text ?? ''"
                        class="size-full object-cover"
                        loading="lazy"
                        decoding="async"
                    />
                </component>
            </div>
        </template>

        <!-- Slide transition -->
        <template v-else>
            <div
                class="flex size-full transition-transform duration-500 ease-in-out"
                :style="{ transform: `translateX(-${currentIndex * 100}%)` }"
            >
                <div
                    v-for="banner in banners"
                    :key="banner.id"
                    class="size-full shrink-0"
                >
                    <component
                        :is="banner.link_url ? 'a' : 'div'"
                        :href="banner.link_url ?? undefined"
                        :target="
                            banner.link_url ? banner.link_target : undefined
                        "
                        :rel="
                            banner.link_target === '_blank'
                                ? 'noopener noreferrer'
                                : undefined
                        "
                        class="block size-full"
                        :class="{ 'cursor-pointer': !!banner.link_url }"
                        @click="handleBannerClick(banner)"
                    >
                        <img
                            :src="banner.image_url"
                            :alt="banner.alt_text ?? ''"
                            class="size-full object-cover"
                            loading="lazy"
                            decoding="async"
                        />
                    </component>
                </div>
            </div>
        </template>

        <!-- Prev arrow -->
        <button
            v-if="showArrows && banners.length > 1"
            type="button"
            :aria-label="t('banner.slider.previous')"
            class="absolute top-1/2 left-3 z-20 flex size-8 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white opacity-0 backdrop-blur-sm transition-all group-hover:opacity-100 hover:bg-black/60"
            @click="goToPrev"
        >
            <ChevronLeft class="size-4" />
        </button>

        <!-- Next arrow -->
        <button
            v-if="showArrows && banners.length > 1"
            type="button"
            :aria-label="t('banner.slider.next')"
            class="absolute top-1/2 right-3 z-20 flex size-8 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white opacity-0 backdrop-blur-sm transition-all group-hover:opacity-100 hover:bg-black/60"
            @click="goToNext"
        >
            <ChevronRight class="size-4" />
        </button>

        <!-- Dot indicators -->
        <div
            v-if="showIndicators && banners.length > 1"
            class="absolute bottom-3 left-1/2 z-20 flex -translate-x-1/2 gap-1.5"
        >
            <button
                v-for="(_, index) in banners"
                :key="index"
                type="button"
                :aria-label="t('banner.slider.go_to_slide', { n: index + 1 })"
                class="rounded-full transition-all duration-300"
                :class="
                    index === currentIndex
                        ? 'h-1.5 w-5 bg-white'
                        : 'h-1.5 w-1.5 bg-white/50 hover:bg-white/80'
                "
                @click="goTo(index)"
            />
        </div>
    </div>

    <!-- Fallback hero (no active banners) -->
    <div
        v-else
        class="flex aspect-[928/252] w-full flex-col items-center justify-center overflow-hidden rounded-xl border border-border bg-gradient-to-br from-muted to-muted/50 p-6 text-center"
    >
        <AppLogoIcon class="size-10 text-muted-foreground/40 sm:size-14" />
        <h1 class="mt-2 text-base font-bold sm:mt-4 sm:text-2xl">
            {{ $t('front.hero.title') }}
        </h1>
        <p class="mt-1 text-xs text-muted-foreground sm:mt-2 sm:text-sm">
            {{ $t('front.hero.subtitle') }}
        </p>
        <Button as-child size="lg" class="mt-4 sm:mt-6">
            <Link href="/stations">
                {{ $t('front.hero.listen_now') }}
            </Link>
        </Button>
    </div>
</template>
