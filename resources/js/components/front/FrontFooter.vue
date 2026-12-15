<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Radio } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import FooterScene from '@/components/front/FooterScene.vue';

/**
 * stationName: set on premium station pages. The footer then collapses to a
 * station-branded copyright line plus the legal links — directory links and
 * the xLocal tagline would pull listeners away from the station's own page.
 */
const props = defineProps<{ stationName?: string | null }>();
const isStationFooter = computed(() => Boolean(props.stationName));

const { t } = useI18n();
const page = usePage();
const siteSettings = computed(
    () => (page.props.siteSettings as Record<string, any>) || {},
);

const currentYear = new Date().getFullYear();

const popularCities = [
    { name: 'Jakarta', slug: 'jakarta' },
    { name: 'Bandung', slug: 'bandung' },
    { name: 'Surabaya', slug: 'surabaya' },
    { name: 'Medan', slug: 'medan' },
    { name: 'Semarang', slug: 'semarang' },
    { name: 'Yogyakarta', slug: 'yogyakarta' },
    { name: 'Denpasar', slug: 'denpasar' },
    { name: 'Makassar', slug: 'makassar' },
    { name: 'Palembang', slug: 'palembang' },
    { name: 'Malang', slug: 'malang' },
];

const popularGenres = [
    { name: 'Pop', slug: 'pop' },
    { name: 'Dangdut', slug: 'dangdut' },
    { name: 'News', slug: 'news' },
    { name: 'Rock', slug: 'rock' },
    { name: 'Jazz', slug: 'jazz' },
    { name: 'Religi', slug: 'religi' },
    { name: 'Talk', slug: 'talk' },
    { name: 'Hits', slug: 'hits' },
];
</script>

<template>
    <footer
        v-if="isStationFooter"
        class="mt-12 shrink-0 border-t border-border/40 bg-card/40 text-xs text-muted-foreground transition-colors"
    >
        <div
            class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-[11px] sm:flex-row sm:px-6 lg:px-8"
            data-test="footer-bottom-bar"
        >
            <p class="text-center sm:text-left">
                {{
                    t('front.footer.station_copyright', {
                        year: currentYear,
                        station: stationName,
                    })
                }}
            </p>
            <div class="flex items-center gap-2">
                <Link
                    href="/privacy"
                    class="transition-colors hover:text-foreground hover:underline"
                >
                    {{ t('front.footer.privacy') }}
                </Link>
                <span aria-hidden="true">&bull;</span>
                <Link
                    href="/terms"
                    class="transition-colors hover:text-foreground hover:underline"
                >
                    {{ t('front.footer.terms') }}
                </Link>
            </div>
        </div>
    </footer>

    <!--
        Directory footer: always rendered in the dark palette (the painted
        dusk scene sets the mood regardless of the visitor's theme). Bleeds
        out of the layout's p-6 so the scene spans edge to edge.
    -->
    <footer
        v-else
        class="dark -mx-6 mt-12 -mb-6 shrink-0 overflow-hidden bg-[#0f1420] text-xs text-muted-foreground"
    >
        <div class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-8 md:grid-cols-4 lg:gap-12">
                <!-- Brand & About -->
                <div class="col-span-2 space-y-3 md:col-span-1">
                    <div
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Radio class="size-4 text-primary" />
                        <span class="text-sm">xLocal</span>
                    </div>
                    <p class="text-xs leading-relaxed text-muted-foreground/80">
                        {{ t('front.footer.about_text') }}
                    </p>
                </div>

                <!-- Popular Cities -->
                <div class="space-y-2.5">
                    <h3 class="font-semibold text-foreground">
                        {{ t('front.footer.cities_title') }}
                    </h3>
                    <ul class="grid grid-cols-2 gap-1.5 sm:grid-cols-1">
                        <li v-for="city in popularCities" :key="city.slug">
                            <Link
                                :href="`/city/${city.slug}`"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                Radio {{ city.name }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Top Genres -->
                <div class="space-y-2.5">
                    <h3 class="font-semibold text-foreground">
                        {{ t('front.footer.genres_title') }}
                    </h3>
                    <ul class="grid grid-cols-2 gap-1.5 sm:grid-cols-1">
                        <li v-for="genre in popularGenres" :key="genre.slug">
                            <Link
                                :href="`/genre/${genre.slug}`"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                Radio {{ genre.name }}
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- Explore & Legal -->
                <div class="space-y-2.5">
                    <h3 class="font-semibold text-foreground">
                        {{ t('front.footer.explore_title') }}
                    </h3>
                    <ul class="space-y-1.5">
                        <li>
                            <Link
                                href="/for-radio-owners"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.footer.add_station') }}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/stations"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.footer.all_stations') }}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/discover"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.nav.discover') }}
                            </Link>
                        </li>
                        <li v-if="siteSettings?.top_chart_enabled">
                            <Link
                                href="/top-chart"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.nav.top_chart') }}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/pro"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.pro.title') }}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/contact"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.nav.contact') }}
                            </Link>
                        </li>
                        <li class="pt-2">
                            <Link
                                href="/privacy"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.footer.privacy') }}
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/terms"
                                class="transition-colors hover:text-foreground hover:underline"
                            >
                                {{ t('front.footer.terms') }}
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <FooterScene />

        <div class="bg-[#2d3036]">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-4 text-[11px] sm:flex-row sm:px-6 lg:px-8"
                data-test="footer-bottom-bar"
            >
                <p>
                    {{ t('front.footer.copyright', { year: currentYear }) }}
                </p>
                <p class="text-muted-foreground/60">
                    {{ t('front.footer.tagline') }}
                </p>
            </div>
        </div>
    </footer>
</template>
