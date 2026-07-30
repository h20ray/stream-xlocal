<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Activity,
    AlignLeft,
    Database,
    FileText,
    Globe,
    Music,
    Radio as RadioIcon,
    Save,
    Server,
    Wifi,
} from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
        <div class="space-y-4">
            <div>
                <h2
                    class="text-xl font-semibold tracking-tight text-foreground"
                >
                    {{ $t('radio.integrations.stream_providers_title') }}
                </h2>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.integrations.stream_providers_subtitle') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <!-- AzuraCast -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-primary/10 p-2.5 text-primary"
                            >
                                <RadioIcon class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{
                                        $t(
                                            'radio.integrations.azuracast_name',
                                        )
                                    }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_azuracast_enabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_azuracast_enabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_azuracast_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_azuracast_enabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.azuracast_desc') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Icecast -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-emerald-500/10 p-2.5 text-emerald-500"
                            >
                                <Server class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{
                                        $t('radio.integrations.icecast_name')
                                    }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_icecast_enabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_icecast_enabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_icecast_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_icecast_enabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.icecast_desc') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Shoutcast -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-indigo-500/10 p-2.5 text-indigo-500"
                            >
                                <Wifi class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{
                                        $t('radio.integrations.shoutcast_name')
                                    }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_shoutcast_enabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_shoutcast_enabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_shoutcast_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_shoutcast_enabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.shoutcast_desc') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- RCS Revma -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-sky-500/10 p-2.5 text-sky-500"
                            >
                                <Activity class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{ $t('radio.integrations.revma_name') }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_revma_enabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_revma_enabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_revma_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_revma_enabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.revma_desc') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- Manual Stream -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-amber-500/10 p-2.5 text-amber-500"
                            >
                                <Globe class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{ $t('radio.integrations.manual_name') }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_manual_enabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_manual_enabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_manual_enabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_manual_enabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.manual_desc') }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Metadata & Lyrics Providers Section -->
        <div class="space-y-4 pt-2">
            <div>
                <h2
                    class="text-xl font-semibold tracking-tight text-foreground"
                >
                    {{ $t('radio.integrations.metadata_providers_title') }}
                </h2>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.integrations.metadata_providers_subtitle') }}
                </p>
            </div>

            <!-- Notice when xLocal Synced Lyrics plugin is deactivated -->
            <div
                v-if="!isLyricsPluginEnabled"
                class="flex flex-col gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-amber-500/20"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="rounded-md bg-amber-500/20 p-2 text-amber-500 dark:bg-amber-500/30"
                    >
                        <Music class="size-5" />
                    </div>
                    <div>
                        <p class="text-sm font-medium text-amber-500">
                            {{
                                $t(
                                    'radio.plugins.lyrics.disabled_notice_title',
                                )
                            }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'radio.plugins.lyrics.disabled_notice_desc',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <Button
                    size="sm"
                    variant="outline"
                    class="border-amber-500/40 text-amber-500 hover:bg-amber-500/10"
                    as-child
                >
                    <Link href="/admin/radio/plugins">
                        {{ $t('radio.plugins.lyrics.enable_plugin') }}
                    </Link>
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <!-- Genius Lyrics -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                    :class="!isLyricsPluginEnabled ? 'opacity-60' : ''"
                >
                    <div>
                        <CardHeader
                            class="flex flex-row items-start justify-between space-y-0 pb-3"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="rounded-lg bg-amber-400/10 p-2.5 text-amber-400"
                                >
                                    <Music class="size-5" />
                                </div>
                                <div>
                                    <CardTitle class="text-base font-semibold">
                                        {{
                                            $t(
                                                'radio.integrations.genius_name',
                                            )
                                        }}
                                    </CardTitle>
                                    <Badge
                                        :variant="
                                            form.provider_genius_enabled && isLyricsPluginEnabled
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="mt-1"
                                    >
                                        {{
                                            form.provider_genius_enabled && isLyricsPluginEnabled
                                                ? $t(
                                                      'radio.integrations.status_active',
                                                  )
                                                : $t(
                                                      'radio.integrations.status_disabled',
                                                  )
                                        }}
                                    </Badge>
                                </div>
                            </div>
                            <Checkbox
                                :key="
                                    form.provider_genius_enabled && isLyricsPluginEnabled
                                        ? 'enabled'
                                        : 'disabled'
                                "
                                v-model:checked="form.provider_genius_enabled"
                                :disabled="!isLyricsPluginEnabled"
                                class="size-5"
                            />
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <p
                                class="text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ $t('radio.integrations.genius_desc') }}
                            </p>
                            <div
                                v-if="form.provider_genius_enabled && isLyricsPluginEnabled"
                                class="space-y-2 pt-2"
                            >
                                <Label
                                    for="genius-token"
                                    class="text-xs font-medium"
                                >
                                    {{
                                        $t(
                                            'radio.integrations.genius_api_token',
                                        )
                                    }}
                                </Label>
                                <Input
                                    id="genius-token"
                                    v-model="form.genius_api_token"
                                    type="password"
                                    :placeholder="
                                        $t(
                                            'radio.integrations.genius_api_token_placeholder',
                                        )
                                    "
                                />
                                <InputError
                                    :message="form.errors.genius_api_token"
                                />
                            </div>
                        </CardContent>
                    </div>
                </Card>

                <!-- Musixmatch -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                    :class="!isLyricsPluginEnabled ? 'opacity-60' : ''"
                >
                    <div>
                        <CardHeader
                            class="flex flex-row items-start justify-between space-y-0 pb-3"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="rounded-lg bg-rose-500/10 p-2.5 text-rose-500"
                                >
                                    <FileText class="size-5" />
                                </div>
                                <div>
                                    <CardTitle class="text-base font-semibold">
                                        {{
                                            $t(
                                                'radio.integrations.musixmatch_name',
                                            )
                                        }}
                                    </CardTitle>
                                    <Badge
                                        :variant="
                                            form.provider_musixmatch_enabled && isLyricsPluginEnabled
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="mt-1"
                                    >
                                        {{
                                            form.provider_musixmatch_enabled && isLyricsPluginEnabled
                                                ? $t(
                                                      'radio.integrations.status_active',
                                                  )
                                                : $t(
                                                      'radio.integrations.status_disabled',
                                                  )
                                        }}
                                    </Badge>
                                </div>
                            </div>
                            <Checkbox
                                :key="
                                    form.provider_musixmatch_enabled && isLyricsPluginEnabled
                                        ? 'enabled'
                                        : 'disabled'
                                "
                                v-model:checked="
                                    form.provider_musixmatch_enabled
                                "
                                :disabled="!isLyricsPluginEnabled"
                                class="size-5"
                            />
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <p
                                class="text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ $t('radio.integrations.musixmatch_desc') }}
                            </p>
                            <div
                                v-if="form.provider_musixmatch_enabled && isLyricsPluginEnabled"
                                class="space-y-2 pt-2"
                            >
                                <Label
                                    for="musixmatch-key"
                                    class="text-xs font-medium"
                                >
                                    {{
                                        $t(
                                            'radio.integrations.musixmatch_api_key',
                                        )
                                    }}
                                </Label>
                                <Input
                                    id="musixmatch-key"
                                    v-model="form.musixmatch_api_key"
                                    type="password"
                                    :placeholder="
                                        $t(
                                            'radio.integrations.musixmatch_api_key_placeholder',
                                        )
                                    "
                                />
                                <InputError
                                    :message="form.errors.musixmatch_api_key"
                                />
                            </div>
                        </CardContent>
                    </div>
                </Card>

                <!-- Chartlyrics -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                    :class="!isLyricsPluginEnabled ? 'opacity-60' : ''"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-purple-500/10 p-2.5 text-purple-500"
                            >
                                <AlignLeft class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{
                                        $t(
                                            'radio.integrations.chartlyrics_name',
                                        )
                                    }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_chartlyrics_enabled && isLyricsPluginEnabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_chartlyrics_enabled && isLyricsPluginEnabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_chartlyrics_enabled && isLyricsPluginEnabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_chartlyrics_enabled"
                            :disabled="!isLyricsPluginEnabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.chartlyrics_desc') }}
                        </p>
                    </CardContent>
                </Card>

                <!-- XLocal Lyrics -->
                <Card
                    class="flex flex-col justify-between border-border bg-card"
                    :class="!isLyricsPluginEnabled ? 'opacity-60' : ''"
                >
                    <CardHeader
                        class="flex flex-row items-start justify-between space-y-0 pb-3"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-lg bg-teal-500/10 p-2.5 text-teal-500"
                            >
                                <Database class="size-5" />
                            </div>
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    {{ $t('radio.integrations.xlocal_name') }}
                                </CardTitle>
                                <Badge
                                    :variant="
                                        form.provider_xlocal_enabled && isLyricsPluginEnabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                    class="mt-1"
                                >
                                    {{
                                        form.provider_xlocal_enabled && isLyricsPluginEnabled
                                            ? $t(
                                                  'radio.integrations.status_active',
                                              )
                                            : $t(
                                                  'radio.integrations.status_disabled',
                                              )
                                    }}
                                </Badge>
                            </div>
                        </div>
                        <Checkbox
                            :key="
                                form.provider_xlocal_enabled && isLyricsPluginEnabled
                                    ? 'enabled'
                                    : 'disabled'
                            "
                            v-model:checked="form.provider_xlocal_enabled"
                            :disabled="!isLyricsPluginEnabled"
                            class="size-5"
                        />
                    </CardHeader>
                    <CardContent>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ $t('radio.integrations.xlocal_desc') }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
