<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Music, Sliders, Sparkles, TrendingUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';

const page = usePage();

const toggling = ref(false);

const isLyricsEnabled = computed({
    get() {
        return !!(
            page.props.siteSettings as { lyrics_plugin_enabled?: boolean }
        )?.lyrics_plugin_enabled;
    },
    set(value: boolean) {
        togglePlugin('lyrics', value);
    },
});

const isTopChartEnabled = computed({
    get() {
        return !!(page.props.siteSettings as { top_chart_enabled?: boolean })
            ?.top_chart_enabled;
    },
    set(value: boolean) {
        togglePlugin('top_chart', value);
    },
});

function togglePlugin(plugin: 'lyrics' | 'top_chart', checked: boolean): void {
    toggling.value = true;

    router.post(
        '/admin/radio/plugins/toggle',
        {
            plugin,
            enabled: checked,
        },
        {
            preserveState: true,
            preserveUrl: true,
            onError: (errors) => {
                console.error('[Plugins] Error toggling plugin:', errors);
            },
            onFinish: () => {
                toggling.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="$t('radio.plugins.page_title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.plugins.page_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('radio.plugins.page_subtitle') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <!-- Lyrics Plugin Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <Music class="size-5" />
                                </div>
                                {{ $t('radio.plugins.lyrics.title') }}
                            </CardTitle>
                        </div>
                        <Checkbox
                            :key="isLyricsEnabled ? 'enabled' : 'disabled'"
                            v-model:checked="isLyricsEnabled"
                            :disabled="toggling"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent class="pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.lyrics.desc') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.plugins.status') }}:
                        <span
                            :class="
                                isLyricsEnabled
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                isLyricsEnabled
                                    ? $t('radio.plugins.active')
                                    : $t('radio.plugins.inactive')
                            }}</span
                        >
                    </span>
                    <Button
                        v-if="isLyricsEnabled"
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/admin/radio/plugins/lyrics">
                            <Sliders class="size-3" />
                            {{ $t('radio.plugins.lyrics.manage') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Dynamic Sanitization Engine Plugin Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <Sparkles class="size-5" />
                                </div>
                                {{
                                    $t(
                                        'radio.plugins.sanitization.manager_title',
                                    )
                                }}
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent class="pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.sanitization.desc') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-emerald-500 uppercase"
                    >
                        Status: {{ $t('radio.plugins.active') }}
                    </span>
                    <Button
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/admin/radio/plugins/sanitization">
                            <Sliders class="size-3" />
                            {{ $t('radio.plugins.sanitization.manage') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Top Chart Plugin Card -->
            <Card
                class="flex flex-col justify-between border-border bg-card shadow-xs"
            >
                <div>
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                class="flex items-center gap-2.5 text-lg font-semibold"
                            >
                                <div
                                    class="rounded-lg bg-primary/10 p-1.5 text-primary"
                                >
                                    <TrendingUp class="size-5" />
                                </div>
                                {{ $t('radio.plugins.top_chart.title') }}
                            </CardTitle>
                        </div>
                        <Checkbox
                            :key="isTopChartEnabled ? 'enabled' : 'disabled'"
                            v-model:checked="isTopChartEnabled"
                            :disabled="toggling"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent class="space-y-2 pb-6">
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.plugins.top_chart.desc') }}
                        </p>
                        <p class="text-[11px] leading-relaxed text-amber-500">
                            {{ $t('radio.plugins.top_chart.analytics_hint') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent
                    class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
                >
                    <span
                        class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.plugins.status') }}:
                        <span
                            :class="
                                isTopChartEnabled
                                    ? 'text-emerald-500'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                isTopChartEnabled
                                    ? $t('radio.plugins.active')
                                    : $t('radio.plugins.inactive')
                            }}</span
                        >
                    </span>
                    <Button
                        v-if="isTopChartEnabled"
                        size="sm"
                        variant="secondary"
                        class="h-7 gap-1.5 text-xs"
                        as-child
                    >
                        <Link href="/top-chart">
                            <TrendingUp class="size-3" />
                            {{ $t('radio.plugins.top_chart.view') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
