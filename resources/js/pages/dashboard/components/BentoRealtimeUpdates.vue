<script setup lang="ts">
import { Activity, Headphones, Radio, Sparkles } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    reach: number;
    onlineStations: number;
    activeListeners: number;
    liveStations: Array<{
        id: number;
        name: string;
        slug: string;
        status: string;
        listeners_count: number;
        artwork_url: string | null;
    }>;
}>();

const { t } = useI18n();
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-sm">
        <CardContent
            class="relative flex min-h-[300px] flex-col justify-between overflow-hidden p-6"
        >
            <!-- 3 Top Metric Mini Boxes -->
            <div class="z-10 grid grid-cols-3 gap-2.5">
                <!-- Total Audience -->
                <div
                    class="flex flex-col items-start gap-1.5 rounded-xl border border-border/80 bg-background/80 p-2.5 shadow-xs"
                >
                    <div
                        class="flex size-7 items-center justify-center rounded-full bg-primary/10 text-primary"
                    >
                        <Activity class="size-3.5" />
                    </div>
                    <span
                        class="text-base font-bold text-foreground tabular-nums"
                        >{{ reach }}</span
                    >
                    <span class="text-[11px] text-muted-foreground">{{
                        t('dashboard.total_audience')
                    }}</span>
                </div>

                <!-- Online Streams -->
                <div
                    class="flex flex-col items-start gap-1.5 rounded-xl border border-border/80 bg-background/80 p-2.5 shadow-xs"
                >
                    <div
                        class="flex size-7 items-center justify-center rounded-full bg-primary/10 text-primary"
                    >
                        <Radio class="size-3.5" />
                    </div>
                    <span
                        class="text-base font-bold text-foreground tabular-nums"
                        >{{ onlineStations }}</span
                    >
                    <span class="text-[11px] text-muted-foreground">{{
                        t('dashboard.active_streams')
                    }}</span>
                </div>

                <!-- Active Listeners -->
                <div
                    class="flex flex-col items-start gap-1.5 rounded-xl border border-border/80 bg-background/80 p-2.5 shadow-xs"
                >
                    <div
                        class="flex size-7 items-center justify-center rounded-full bg-primary/10 text-primary"
                    >
                        <Headphones class="size-3.5" />
                    </div>
                    <span
                        class="text-base font-bold text-foreground tabular-nums"
                        >{{ activeListeners }}</span
                    >
                    <span class="text-[11px] text-muted-foreground">{{
                        t('dashboard.listeners')
                    }}</span>
                </div>
            </div>

            <!-- Background Concentric Orbit Rings -->
            <div
                class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-40"
            >
                <svg
                    viewBox="0 0 400 400"
                    fill="none"
                    class="size-80 text-border"
                >
                    <circle
                        cx="200"
                        cy="200"
                        r="180"
                        stroke="currentColor"
                        stroke-width="1.2"
                        stroke-dasharray="4 4"
                    />
                    <circle
                        cx="200"
                        cy="200"
                        r="130"
                        stroke="currentColor"
                        stroke-width="1.2"
                    />
                    <circle
                        cx="200"
                        cy="200"
                        r="80"
                        stroke="currentColor"
                        stroke-width="1.2"
                    />
                </svg>
            </div>

            <!-- Live Station Cards Stack -->
            <div class="z-10 mt-6 flex flex-col gap-2">
                <template v-if="liveStations.length > 0">
                    <div
                        v-for="(station, index) in liveStations.slice(0, 2)"
                        :key="station.id"
                        class="flex items-center justify-between rounded-xl border border-border/80 bg-background/90 p-3 shadow-xs backdrop-blur-xs transition-transform duration-300 hover:scale-[1.01]"
                        :class="{ 'opacity-90': index === 1 }"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted"
                            >
                                <img
                                    v-if="station.artwork_url"
                                    :src="station.artwork_url"
                                    :alt="station.name"
                                    class="size-full object-cover"
                                />
                                <Radio
                                    v-else
                                    class="size-5 text-muted-foreground"
                                />
                            </div>
                            <div class="flex min-w-0 flex-col">
                                <span
                                    class="truncate text-sm font-semibold text-foreground"
                                    >{{ station.name }}</span
                                >
                                <span class="text-xs text-muted-foreground">
                                    {{
                                        t('dashboard.listeners_count', {
                                            count: station.listeners_count,
                                        })
                                    }}
                                </span>
                            </div>
                        </div>

                        <Badge
                            :variant="
                                station.status === 'online'
                                    ? 'default'
                                    : 'secondary'
                            "
                            class="shrink-0 text-[11px] font-medium capitalize"
                        >
                            {{
                                station.status === 'online'
                                    ? t('dashboard.status_online')
                                    : station.status === 'warning'
                                      ? t('dashboard.status_warning')
                                      : t('dashboard.status_offline')
                            }}
                        </Badge>
                    </div>
                </template>
                <div
                    v-else
                    class="flex items-center justify-center rounded-xl border border-dashed border-border/80 bg-background/50 p-4 text-xs text-muted-foreground"
                >
                    <Sparkles class="mr-2 size-4 text-primary" />
                    {{ t('dashboard.live_broadcasts') }}
                </div>
            </div>
        </CardContent>

        <CardContent
            class="flex flex-col gap-1.5 border-t border-border/60 p-6 pt-4"
        >
            <h3 class="text-lg font-semibold tracking-tight text-foreground">
                {{ t('dashboard.regular_updates_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ t('dashboard.regular_updates_desc') }}
            </p>
            <p class="text-xs text-muted-foreground/80">
                {{ t('dashboard.updated_snapshot') }}
            </p>
        </CardContent>
    </Card>
</template>
