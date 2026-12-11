<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Newspaper, Radio, Rss } from '@lucide/vue';
import { computed } from 'vue';
import type { NewsStation } from '../types';

const props = defineProps<{
    station: NewsStation;
}>();

// The station brand colour drives links and accents on newsroom pages.
const accentStyle = computed(() =>
    props.station.accent_color
        ? { '--news-accent': props.station.accent_color }
        : {},
);
</script>

<template>
    <div class="news-shell -mx-6 -mt-6" :style="accentStyle">
        <header class="relative overflow-hidden border-b border-border/60">
            <img
                v-if="station.banner_url"
                :src="station.banner_url"
                alt=""
                aria-hidden="true"
                class="absolute inset-0 size-full object-cover opacity-25 blur-sm"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-background via-background/80 to-background/40"
            />
            <div
                class="relative mx-auto flex w-full max-w-5xl flex-wrap items-center gap-4 px-4 py-5 sm:px-6"
            >
                <Link
                    :href="station.public_url"
                    class="flex min-w-0 flex-1 items-center gap-3"
                >
                    <div
                        class="size-12 shrink-0 overflow-hidden rounded-xl bg-card shadow sm:size-14"
                    >
                        <img
                            v-if="station.logo_url"
                            :src="station.logo_url"
                            :alt="station.name"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center text-muted-foreground"
                        >
                            <Radio class="size-6" />
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p
                            class="truncate text-base font-bold text-foreground sm:text-lg"
                        >
                            {{ station.name }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ $t('news_public.newsroom') }}
                            <span v-if="station.frequency">
                                · {{ station.frequency }}</span
                            >
                            <span v-if="station.city">
                                · {{ station.city }}</span
                            >
                        </p>
                    </div>
                </Link>

                <nav class="flex items-center gap-2">
                    <Link
                        :href="station.news_url"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-border bg-background/70 px-3 text-sm font-medium text-foreground hover:bg-accent"
                    >
                        <Newspaper class="size-4" />
                        <span class="hidden sm:inline">{{
                            $t('news_public.all_news')
                        }}</span>
                    </Link>
                    <a
                        :href="station.rss_url"
                        class="inline-flex size-9 items-center justify-center rounded-full border border-border bg-background/70 text-foreground hover:bg-accent"
                        :title="$t('news_public.rss_feed')"
                        :aria-label="$t('news_public.rss_feed')"
                    >
                        <Rss class="size-4" />
                    </a>
                    <Link
                        :href="station.public_url"
                        class="news-accent-bg inline-flex h-9 items-center gap-1.5 rounded-full px-4 text-sm font-semibold text-white shadow-sm hover:opacity-90"
                    >
                        <Radio class="size-4" />
                        {{ $t('news_public.listen_live') }}
                    </Link>
                </nav>
            </div>
        </header>

        <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
            <slot />
        </div>
    </div>
</template>

<style scoped>
.news-shell {
    --news-accent-color: var(--news-accent, var(--primary));
}

.news-shell :deep(.news-accent-text) {
    color: var(--news-accent-color);
}

.news-shell :deep(.news-accent-bg) {
    background-color: var(--news-accent-color);
}
</style>
