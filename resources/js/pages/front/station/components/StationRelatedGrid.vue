<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Headphones } from '@lucide/vue';
import { getPublicStationUrl } from '@/lib/stationUrl';
import type { RelatedStation } from '../types';

defineProps<{
    related: RelatedStation[];
    isPremium?: boolean;
}>();

function stationUrl(station: RelatedStation): string {
    return getPublicStationUrl(station);
}
</script>

<template>
    <div>
        <section v-if="!isPremium && related.length">
            <h2
                class="mb-3 text-sm font-semibold tracking-wider text-muted-foreground uppercase"
            >
                {{ $t('front.station.related') }}
            </h2>
            <div class="space-y-2">
                <Link
                    v-for="rel in related"
                    :key="rel.id"
                    :href="stationUrl(rel)"
                    class="flex flex-row items-center gap-3 rounded-xl border bg-card p-3 transition-colors hover:bg-muted/50"
                >
                    <div
                        class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted"
                    >
                        <img
                            v-if="rel.logo_url"
                            :src="rel.logo_url"
                            :alt="rel.name"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center"
                        >
                            <Headphones
                                class="size-5 text-muted-foreground/40"
                            />
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-foreground">
                            {{ rel.name }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ rel.genre }}
                        </p>
                    </div>
                </Link>
            </div>
        </section>
    </div>
</template>
