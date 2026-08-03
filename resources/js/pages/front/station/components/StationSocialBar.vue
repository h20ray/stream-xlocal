<script setup lang="ts">
import { getSocialIcon } from '@/lib/social';
import type { SocialLink } from '@/types';
import type { StationProfile } from '../types';

defineProps<{
    station: StationProfile;
    socialLinks: SocialLink[];
}>();

function formatUrlDomain(url: string): string {
    try {
        const parsed = new URL(url);

        return parsed.hostname.replace('www.', '');
    } catch {
        return url;
    }
}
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
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-all hover:-translate-y-0.5 hover:bg-muted/50"
                    >
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg text-white"
                            :style="{
                                backgroundColor: link.color || '#6B7280',
                            }"
                        >
                            <template v-if="link.icon === 'facebook'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-5"
                                >
                                    <path
                                        d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'twitter'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-5"
                                >
                                    <path
                                        d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'instagram'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="size-5"
                                >
                                    <rect
                                        width="20"
                                        height="20"
                                        x="2"
                                        y="2"
                                        rx="5"
                                        ry="5"
                                    />
                                    <path
                                        d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"
                                    />
                                    <line
                                        x1="17.5"
                                        x2="17.51"
                                        y1="6.5"
                                        y2="6.5"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'youtube'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-5"
                                >
                                    <path
                                        d="M23.498 6.163a3.003 3.003 0 0 0-2.11-2.11C19.53 3.545 12 3.545 12 3.545s-7.53 0-9.388.508a3.003 3.003 0 0 0-2.11 2.11C0 8.017 0 12 0 12s0 3.983.502 5.837a3.003 3.003 0 0 0 2.11 2.11c1.858.507 9.388.507 9.388.507s7.53 0 9.388-.507a3.003 3.003 0 0 0 2.11-2.11C24 15.983 24 12 24 12s0-3.983-.502-5.837zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"
                                    />
                                </svg>
                            </template>
                            <template v-else>
                                <component
                                    :is="getSocialIcon(link.icon)"
                                    class="size-5"
                                />
                            </template>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ link.label }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ formatUrlDomain(link.url) }}
                            </p>
                        </div>
                    </a>
                </div>
            </div>
        </section>
    </div>
</template>
