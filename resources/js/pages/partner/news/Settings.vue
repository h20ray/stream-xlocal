<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, Copy, TriangleAlert } from '@lucide/vue';
import { ref } from 'vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { postStatusClass } from './postStatus';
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

    <div class="max-w-3xl space-y-6">
        <AdminPageHeader
            :title="$t('news_admin.settings.title')"
            :description="$t('news_admin.settings.subtitle')"
        />

        <dl
            class="divide-y rounded-xl border bg-card text-sm text-card-foreground shadow-sm"
        >
            <div
                v-for="link in [
                    { key: 'public_url', url: settings.public_url },
                    { key: 'rss', url: settings.rss_url },
                ]"
                :key="link.key"
                class="space-y-2 px-6 py-4"
            >
                <dt class="font-semibold">
                    {{ $t(`news_admin.settings.${link.key}`) }}
                </dt>
                <dd class="flex flex-wrap items-center gap-3">
                    <a
                        :href="link.url"
                        target="_blank"
                        rel="noopener"
                        class="font-mono text-xs break-all text-primary hover:underline"
                        >{{ link.url }}</a
                    >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="copy(link.url)"
                    >
                        <Check v-if="copiedUrl === link.url" />
                        <Copy v-else />
                        {{
                            copiedUrl === link.url
                                ? $t('news_admin.settings.copied')
                                : $t('news_admin.settings.copy')
                        }}
                    </Button>
                </dd>
            </div>
            <div class="space-y-1 px-6 py-4">
                <dt class="font-semibold">
                    {{ $t('news_admin.settings.status') }}
                </dt>
                <dd>
                    <Badge
                        variant="outline"
                        :class="
                            settings.enabled
                                ? postStatusClass('published')
                                : postStatusClass('draft')
                        "
                    >
                        {{
                            settings.enabled
                                ? $t('news_admin.settings.enabled')
                                : $t('news_admin.settings.disabled')
                        }}
                    </Badge>
                </dd>
            </div>
            <div class="space-y-1 px-6 py-4">
                <dt class="font-semibold">
                    {{ $t('news_admin.settings.path') }}
                </dt>
                <dd class="text-muted-foreground">/{{ settings.path }}</dd>
            </div>
        </dl>

        <Alert v-if="!settings.is_public">
            <TriangleAlert />
            <AlertDescription>
                {{ $t('news_admin.settings.not_public') }}
            </AlertDescription>
        </Alert>

        <p class="text-sm text-muted-foreground">
            {{ $t('news_admin.settings.pro_note') }}
        </p>
    </div>
</template>
