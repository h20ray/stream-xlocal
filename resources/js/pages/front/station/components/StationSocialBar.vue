<script setup lang="ts">
import SocialLinkIcon from '@/components/SocialLinkIcon.vue';
import { formatSocialLinkSubtitle, isExternalHttpUrl } from '@/lib/social';
import type { SocialLink } from '@/types';
import type { StationProfile } from '../types';

defineProps<{
    station: StationProfile;
    socialLinks: SocialLink[];
}>();
</script>

<template>
    <div>
        <section class="space-y-4">
            <!-- Social Links -->
            <div v-if="station.is_verified && socialLinks.length">
                <h2
                    class="mb-3 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    {{ $t('front.station.social_links') }}
                </h2>
                <div class="space-y-2">
                    <a
                        v-for="link in socialLinks"
                        :key="link.id"
                        :href="link.url"
                        :target="
                            isExternalHttpUrl(link.url) ? '_blank' : undefined
                        "
                        :rel="
                            isExternalHttpUrl(link.url)
                                ? 'noopener noreferrer'
                                : undefined
                        "
                        class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-all hover:-translate-y-0.5 hover:bg-muted/50"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg text-white"
                            :style="{
                                backgroundColor: link.color || '#6B7280',
                            }"
                        >
                            <SocialLinkIcon :icon="link.icon" class="size-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ link.label }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ formatSocialLinkSubtitle(link.url) }}
                            </p>
                        </div>
                    </a>
                </div>
            </div>
        </section>
    </div>
</template>
