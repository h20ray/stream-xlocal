<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import MetadataProvidersSection from '@/pages/radio/integrations/MetadataProvidersSection.vue';
import StreamProvidersSection from '@/pages/radio/integrations/StreamProvidersSection.vue';
import { update as updateIntegrationsRoute } from '@/routes/admin/radio/integrations';

interface ProviderConfig {
    id: string;
    enabled: boolean;
    api_token?: string;
    api_key?: string;
}

interface ProvidersProps {
    stream?: Record<string, ProviderConfig>;
    metadata?: Record<string, ProviderConfig>;
}

const props = defineProps<{
    providers?: ProvidersProps;
}>();

const page = usePage();

const isLyricsPluginEnabled = computed(() => {
    return !!(page.props.siteSettings as { lyrics_plugin_enabled?: boolean })
        ?.lyrics_plugin_enabled;
});

const form = useForm({
    provider_azuracast_enabled:
        props.providers?.stream?.azuracast?.enabled ?? true,
    provider_icecast_enabled: props.providers?.stream?.icecast?.enabled ?? true,
    provider_shoutcast_enabled:
        props.providers?.stream?.shoutcast?.enabled ?? true,
    provider_revma_enabled: props.providers?.stream?.revma?.enabled ?? true,
    provider_radiojar_enabled:
        props.providers?.stream?.radiojar?.enabled ?? true,
    provider_manual_enabled: props.providers?.stream?.manual?.enabled ?? true,
    provider_genius_enabled:
        props.providers?.metadata?.genius?.enabled ?? true,
    genius_api_token: props.providers?.metadata?.genius?.api_token ?? '',
    provider_musixmatch_enabled:
        props.providers?.metadata?.musixmatch?.enabled ?? true,
    musixmatch_api_key: props.providers?.metadata?.musixmatch?.api_key ?? '',
    provider_chartlyrics_enabled:
        props.providers?.metadata?.chartlyrics?.enabled ?? true,
    provider_xlocal_enabled:
        props.providers?.metadata?.xlocal?.enabled ?? true,
});

function submit() {
    form.post(updateIntegrationsRoute.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('radio.integrations.page_title')" />

    <div class="space-y-6 p-6">
        <!-- Page Header with Top-Right Unified Save Action -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.integrations.page_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('radio.integrations.page_subtitle') }}
                </p>
            </div>
            <Button type="button" :disabled="form.processing" @click="submit">
                <Save class="mr-2 size-4" />
                {{
                    form.processing
                        ? $t('radio.integrations.saving')
                        : $t('radio.integrations.save_changes')
                }}
            </Button>
        </div>

        <!-- Stream Providers Section -->
        <StreamProvidersSection :form="form" />

        <!-- Metadata Providers Section -->
        <MetadataProvidersSection
            :form="form"
            :is-lyrics-plugin-enabled="isLyricsPluginEnabled"
        />
    </div>
</template>
