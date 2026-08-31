<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Radio } from '@lucide/vue';
import StationFrequencyBadge from '@/components/StationFrequencyBadge.vue';
import StationPlaceholderIcon from '@/components/StationPlaceholderIcon.vue';
import { getPublicStationUrl } from '@/lib/stationUrl';
import type { NetworkStationItem, StationNetworkData } from '../types';

defineProps<{
    network: StationNetworkData;
}>();

function stationUrl(station: NetworkStationItem): string {
    return getPublicStationUrl(station);
}
</script>

<template>
    <div>
        <section v-if="network && network.stations && network.stations.length">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-1.5 overflow-hidden">
                    <Radio class="size-4 shrink-0 text-primary" />
                    <h2
                        class="truncate text-sm font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{
                            $t('front.station.network_title', {
                                name: network.name,
                            })
                        }}
                    </h2>
                </div>
                <span
                    class="shrink-0 rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                >
                    {{
                        $t('front.station.network_stations_count', {
                            count: network.total_stations,
                        })
                    }}
                </span>
            </div>

            <div class="space-y-2">
                <Link
                    v-for="st in network.stations"
                    :key="st.id"
                    :href="stationUrl(st)"
                    class="group flex flex-row items-center gap-3 rounded-xl border border-border/80 bg-card p-3 transition-all duration-200 hover:border-primary/40 hover:bg-muted/50 hover:shadow-xs"
                >
                    <div
                        class="size-10 shrink-0 overflow-hidden rounded-lg bg-muted"
                    >
                        <img
                            v-if="st.logo_url"
                            :src="st.logo_url"
                            :alt="st.name"
                            class="size-full object-cover transition-transform duration-300 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center overflow-hidden"
                        >
                            <StationPlaceholderIcon />
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <p
                                class="truncate text-sm font-medium text-foreground transition-colors group-hover:text-primary"
                            >
                                {{ st.name }}
                            </p>
                            <span
                                v-if="st.is_network_parent"
                                class="py-0.2 shrink-0 rounded bg-amber-500/10 px-1.5 text-[10px] font-medium text-amber-600 dark:text-amber-400"
                            >
                                {{ $t('front.station.flagship_badge') }}
                            </span>
                        </div>

                        <div
                            class="mt-0.5 flex items-center gap-1.5 overflow-hidden"
                        >
                            <StationFrequencyBadge
                                v-if="st.frequency"
                                :frequency="st.frequency"
                                size="sm"
                                class="shrink-0"
                            />
                            <p class="truncate text-xs text-muted-foreground">
                                {{ st.city || st.country || st.genre }}
                            </p>
                        </div>
                    </div>
                </Link>
            </div>
        </section>
    </div>
</template>
