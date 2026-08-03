<script setup lang="ts">
import { AlignLeft, FileText, Globe, Music } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface FormState {
    provider_genius_enabled: boolean;
    genius_api_token: string;
    provider_musixmatch_enabled: boolean;
    musixmatch_api_key: string;
    provider_chartlyrics_enabled: boolean;
    provider_xlocal_enabled: boolean;
    errors: Record<string, string>;
}

const props = defineProps<{
    form: FormState;
    isLyricsPluginEnabled: boolean;
}>();
</script>

<template>
    <div class="space-y-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-foreground">
                {{ $t('radio.integrations.metadata_providers_title') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{ $t('radio.integrations.metadata_providers_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <!-- Genius -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-yellow-500/10 p-2.5 text-yellow-500"
                        >
                            <FileText class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.genius_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_genius_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_genius_enabled
                                        ? $t('radio.integrations.status_active')
                                        : $t(
                                              'radio.integrations.status_disabled',
                                          )
                                }}
                            </Badge>
                        </div>
                    </div>
                    <Checkbox
                        :key="
                            props.form.provider_genius_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_genius_enabled"
                    />
                </CardHeader>
                <CardContent
                    class="space-y-3 pt-0 text-xs text-muted-foreground"
                >
                    <p>{{ $t('radio.integrations.genius_desc') }}</p>

                    <div
                        v-if="props.form.provider_genius_enabled"
                        class="space-y-1.5 pt-1"
                    >
                        <Label for="genius_api_token" class="text-xs">
                            {{ $t('radio.integrations.genius_token_label') }}
                        </Label>
                        <Input
                            id="genius_api_token"
                            v-model="props.form.genius_api_token"
                            type="password"
                            placeholder="Enter Genius Client Access Token"
                            class="h-8 text-xs"
                        />
                        <InputError
                            :message="props.form.errors.genius_api_token"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Musixmatch -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-red-500/10 p-2.5 text-red-500"
                        >
                            <Music class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.musixmatch_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_musixmatch_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_musixmatch_enabled
                                        ? $t('radio.integrations.status_active')
                                        : $t(
                                              'radio.integrations.status_disabled',
                                          )
                                }}
                            </Badge>
                        </div>
                    </div>
                    <Checkbox
                        :key="
                            props.form.provider_musixmatch_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_musixmatch_enabled"
                    />
                </CardHeader>
                <CardContent
                    class="space-y-3 pt-0 text-xs text-muted-foreground"
                >
                    <p>{{ $t('radio.integrations.musixmatch_desc') }}</p>

                    <div
                        v-if="props.form.provider_musixmatch_enabled"
                        class="space-y-1.5 pt-1"
                    >
                        <Label for="musixmatch_api_key" class="text-xs">
                            {{ $t('radio.integrations.musixmatch_key_label') }}
                        </Label>
                        <Input
                            id="musixmatch_api_key"
                            v-model="props.form.musixmatch_api_key"
                            type="password"
                            placeholder="Enter Musixmatch API Key"
                            class="h-8 text-xs"
                        />
                        <InputError
                            :message="props.form.errors.musixmatch_api_key"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- ChartLyrics -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-cyan-500/10 p-2.5 text-cyan-500"
                        >
                            <Globe class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.chartlyrics_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_chartlyrics_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_chartlyrics_enabled
                                        ? $t('radio.integrations.status_active')
                                        : $t(
                                              'radio.integrations.status_disabled',
                                          )
                                }}
                            </Badge>
                        </div>
                    </div>
                    <Checkbox
                        :key="
                            props.form.provider_chartlyrics_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="
                            props.form.provider_chartlyrics_enabled
                        "
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.chartlyrics_desc') }}
                </CardContent>
            </Card>

            <!-- XLocal Sync -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-indigo-500/10 p-2.5 text-indigo-500"
                        >
                            <AlignLeft class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.xlocal_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_xlocal_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_xlocal_enabled
                                        ? $t('radio.integrations.status_active')
                                        : $t(
                                              'radio.integrations.status_disabled',
                                          )
                                }}
                            </Badge>
                        </div>
                    </div>
                    <Checkbox
                        :key="
                            props.form.provider_xlocal_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_xlocal_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.xlocal_desc') }}
                </CardContent>
            </Card>
        </div>
    </div>
</template>
