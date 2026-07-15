<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BarChart3 } from '@lucide/vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
</script>

<template>
    <Head :title="$t('radio.analytics.page_title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.analytics.page_title') }}
                </h1>
                <p class="text-muted-foreground">
                    {{ $t('radio.analytics.page_subtitle') }}
                </p>
            </div>
        </div>

        <Card class="border-border bg-card">
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <BarChart3 class="size-5 text-primary" />
                    {{ $t('radio.analytics.card_title') }}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div
                    class="flex h-[300px] items-center justify-center rounded-lg border border-dashed border-border bg-muted/20"
                >
                    <p class="text-muted-foreground">
                        {{ $t('radio.analytics.coming_soon') }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
