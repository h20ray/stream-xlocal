<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { PackageOpen, Sparkles } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { ptcgRoutes } from '@/lib/ptcg/routes';

defineProps<{
    stats: {
        total_cards: number;
        total_owned_unique: number;
        total_copies: number;
        global_completion_pct: number;
        coins: number;
        packs_opened: number;
    };
}>();

const { t } = useI18n();
</script>

<template>
    <Card
        class="relative overflow-hidden border-border/80 bg-card/60 shadow-sm backdrop-blur-md"
    >
        <div
            class="pointer-events-none absolute -top-16 -right-16 h-64 w-64 rounded-full bg-primary/10 blur-3xl"
        ></div>

        <CardContent
            class="flex flex-col items-start justify-between gap-5 p-4 sm:p-6 md:flex-row md:items-center"
        >
            <!-- Left info -->
            <div class="z-10 space-y-1.5">
                <div class="flex items-center gap-2">
                    <Badge
                        variant="outline"
                        class="border-amber-500/40 bg-amber-500/10 text-[10px] font-bold tracking-wider text-amber-400 uppercase"
                    >
                        {{ t('ptcg.binder.collection_badge') }}
                    </Badge>
                    <span
                        class="flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Sparkles class="h-3 w-3 text-amber-400" />
                        <span>{{ t('ptcg.binder.live_sync') }}</span>
                    </span>
                </div>
                <h1
                    class="text-2xl font-black tracking-tight text-foreground sm:text-3xl"
                >
                    {{ t('ptcg.binder.title') }}
                </h1>
                <p
                    class="max-w-xl text-xs leading-relaxed text-muted-foreground sm:text-sm"
                >
                    {{ t('ptcg.binder.subtitle') }}
                </p>
            </div>

            <!-- Right stats & Open Packs CTA -->
            <div
                class="z-10 flex w-full flex-wrap items-center gap-2.5 sm:w-auto sm:gap-3"
            >
                <!-- Owned Count Card -->
                <div
                    class="flex-1 rounded-xl border border-border/80 bg-background/80 px-3.5 py-2 sm:flex-initial"
                >
                    <div
                        class="text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('ptcg.binder.unique_owned') }}
                    </div>
                    <div
                        class="flex items-baseline gap-1 text-lg font-black text-foreground"
                    >
                        <span>{{ stats.total_owned_unique }}</span>
                        <span
                            class="text-xs font-semibold text-muted-foreground"
                            >/ {{ stats.total_cards }}</span
                        >
                    </div>
                </div>

                <!-- Global Completion Card -->
                <div
                    class="min-w-[110px] flex-1 rounded-xl border border-border/80 bg-background/80 px-3.5 py-2 sm:flex-initial"
                >
                    <div
                        class="text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ t('ptcg.binder.completion') }}
                    </div>
                    <div class="text-lg font-black text-emerald-400">
                        {{ stats.global_completion_pct }}%
                    </div>
                    <div
                        class="mt-1 h-1 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full bg-emerald-500"
                            :style="{
                                width: stats.global_completion_pct + '%',
                            }"
                        ></div>
                    </div>
                </div>

                <!-- Open Packs Button -->
                <Button
                    as-child
                    class="w-full text-xs font-black tracking-wider uppercase shadow-md sm:w-auto"
                    size="default"
                >
                    <Link
                        :href="ptcgRoutes.packs()"
                        class="flex items-center justify-center gap-2"
                    >
                        <PackageOpen class="h-4 w-4" />
                        <span>{{ t('ptcg.binder.open_packs') }}</span>
                    </Link>
                </Button>
            </div>
        </CardContent>
    </Card>
</template>
