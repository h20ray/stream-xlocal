<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { NewsStation, NewsViewer } from './types';

defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    settings: {
        enabled: boolean;
        path: string;
        is_premium: boolean;
        public_url: string;
        rss_url: string;
        is_public: boolean;
    };
}>();

const copiedUrl = ref<string | null>(null);

async function copy(url: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(url);
        copiedUrl.value = url;
    } catch {
        copiedUrl.value = null;
    }
}
</script>

<template>
    <Head :title="$t('news_admin.settings.title')" />

    <div class="max-w-3xl space-y-5">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">
                {{ $t('news_admin.settings.title') }}
            </h2>
            <p class="text-base text-muted-foreground">
                {{ $t('news_admin.settings.subtitle') }}
            </p>
        </div>

        <dl
            class="divide-y rounded-xl border bg-card text-base text-card-foreground shadow-sm"
        >
            <div
                v-for="link in [
                    { key: 'public_url', url: settings.public_url },
                    { key: 'rss', url: settings.rss_url },
                ]"
                :key="link.key"
                class="space-y-2 p-4"
            >
                <dt class="font-semibold">
                    {{ $t(`news_admin.settings.${link.key}`) }}
                </dt>
                <dd class="flex flex-wrap items-center gap-3">
                    <a
                        :href="link.url"
                        target="_blank"
                        rel="noopener"
                        class="break-all text-primary underline underline-offset-4"
                        >{{ link.url }}</a
                    >
                    <Button
                        type="button"
                        variant="outline"
                        size="xl"
                        @click="copy(link.url)"
                    >
                        {{
                            copiedUrl === link.url
                                ? $t('news_admin.settings.copied')
                                : $t('news_admin.settings.copy')
                        }}
                    </Button>
                </dd>
            </div>
            <div class="space-y-1 p-4">
                <dt class="font-semibold">
                    {{ $t('news_admin.settings.status') }}
                </dt>
                <dd class="text-muted-foreground">
                    {{
                        settings.enabled
                            ? $t('news_admin.settings.enabled')
                            : $t('news_admin.settings.disabled')
                    }}
                </dd>
            </div>
            <div class="space-y-1 p-4">
                <dt class="font-semibold">
                    {{ $t('news_admin.settings.path') }}
                </dt>
                <dd class="text-muted-foreground">/{{ settings.path }}</dd>
            </div>
        </dl>

        <p
            v-if="!settings.is_public"
            class="rounded-md border border-amber-500/40 bg-amber-500/10 p-4 text-base text-amber-700 dark:text-amber-300"
        >
            {{ $t('news_admin.settings.not_public') }}
        </p>

        <p class="text-base text-muted-foreground">
            {{ $t('news_admin.settings.pro_note') }}
        </p>
    </div>
</template>
