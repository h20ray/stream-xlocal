<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Music, Puzzle, Sliders } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';

const page = usePage();

const toggling = ref(false);

const isLyricsEnabled = computed({
    get() {
        return !!(page.props.siteSettings as { lyrics_plugin_enabled?: boolean })?.lyrics_plugin_enabled;
    },
    set(value: boolean) {
        toggleLyricsPlugin(value);
    }
});

function toggleLyricsPlugin(checked: boolean): void {
    toggling.value = true;
    
    router.post(
        '/admin/radio/plugins/toggle',
        {
            plugin: 'lyrics',
            enabled: checked,
        },
        {
            preserveState: true,
            preserveUrl: true,
            onError: (errors) => {
                console.error('[Lyrics Plugin] Error toggling plugin:', errors);
            },
            onFinish: () => {
                toggling.value = false;
            },
        }
    );
}
</script>

<template>
    <Head :title="$t('radio.plugins.page_title')" />

    <div class="space-y-6 p-6 max-w-5xl mx-auto">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.plugins.page_title') }}
                </h1>
                <p class="text-muted-foreground text-sm">
                    {{ $t('radio.plugins.page_subtitle') }}
                </p>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <!-- Lyrics Plugin Card -->
            <Card class="border-border bg-card shadow-xs flex flex-col justify-between">
                <div>
                    <CardHeader class="flex flex-row items-start justify-between space-y-0 pb-3">
                        <div class="space-y-1">
                            <CardTitle class="flex items-center gap-2.5 text-lg font-semibold">
                                <div class="p-1.5 bg-primary/10 rounded-lg text-primary">
                                    <Music class="size-5" />
                                </div>
                                {{ $t('radio.plugins.lyrics.title') }}
                            </CardTitle>
                        </div>
                        <Checkbox
                            :key="isLyricsEnabled ? 'enabled' : 'disabled'"
                            v-model="isLyricsEnabled"
                            :disabled="toggling"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent class="pb-6">
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            {{ $t('radio.plugins.lyrics.desc') }}
                        </p>
                    </CardContent>
                </div>
                <CardContent class="pt-0 border-t border-border/40 py-3 bg-muted/5 flex items-center justify-between rounded-b-xl">
                    <span class="text-[10px] font-medium uppercase tracking-wider text-muted-foreground">
                        Status: <span :class="isLyricsEnabled ? 'text-emerald-500' : 'text-muted-foreground'">{{ isLyricsEnabled ? $t('radio.plugins.active') : $t('radio.plugins.inactive') }}</span>
                    </span>
                    <Button
                        v-if="isLyricsEnabled"
                        size="sm"
                        variant="secondary"
                        class="h-7 text-xs gap-1.5"
                        as-child
                    >
                        <Link href="/admin/radio/plugins/lyrics">
                            <Sliders class="size-3" />
                            {{ $t('radio.plugins.lyrics.manage') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- Other Plugins Placeholder -->
            <Card class="border-border bg-card/40 border-dashed shadow-none flex flex-col justify-center items-center p-8 h-[178px]">
                <Puzzle class="size-8 text-muted-foreground/35 mb-2.5" />
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.plugins.coming_soon') }}
                </p>
            </Card>
        </div>
    </div>
</template>
