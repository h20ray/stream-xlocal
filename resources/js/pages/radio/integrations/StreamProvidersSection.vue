<script setup lang="ts">
import {
    Activity,
    Database,
    Radio as RadioIcon,
    Server,
    Wifi,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';

interface FormState {
    provider_azuracast_enabled: boolean;
    provider_icecast_enabled: boolean;
    provider_shoutcast_enabled: boolean;
    provider_revma_enabled: boolean;
    provider_radiojar_enabled: boolean;
    provider_manual_enabled: boolean;
}

const props = defineProps<{
    form: FormState;
}>();
</script>

<template>
    <div class="space-y-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-foreground">
                {{ $t('radio.integrations.stream_providers_title') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{ $t('radio.integrations.stream_providers_subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <!-- AzuraCast -->
            <Card class="flex flex-col justify-between border-border bg-card">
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
                                {{ $t('radio.integrations.azuracast_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_azuracast_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_azuracast_enabled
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
                            props.form.provider_azuracast_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_azuracast_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.azuracast_desc') }}
                </CardContent>
            </Card>

            <!-- Icecast -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-blue-500/10 p-2.5 text-blue-500"
                        >
                            <Server class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.icecast_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_icecast_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_icecast_enabled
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
                            props.form.provider_icecast_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_icecast_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.icecast_desc') }}
                </CardContent>
            </Card>

            <!-- SHOUTcast -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-orange-500/10 p-2.5 text-orange-500"
                        >
                            <Wifi class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.shoutcast_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_shoutcast_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_shoutcast_enabled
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
                            props.form.provider_shoutcast_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_shoutcast_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.shoutcast_desc') }}
                </CardContent>
            </Card>

            <!-- Revma -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-purple-500/10 p-2.5 text-purple-500"
                        >
                            <Activity class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.revma_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_revma_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_revma_enabled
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
                            props.form.provider_revma_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_revma_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.revma_desc') }}
                </CardContent>
            </Card>

            <!-- RadioJar -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-pink-500/10 p-2.5 text-pink-500"
                        >
                            <RadioIcon class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.radiojar_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_radiojar_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_radiojar_enabled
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
                            props.form.provider_radiojar_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_radiojar_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.radiojar_desc') }}
                </CardContent>
            </Card>

            <!-- Manual -->
            <Card class="flex flex-col justify-between border-border bg-card">
                <CardHeader
                    class="flex flex-row items-start justify-between space-y-0 pb-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-lg bg-emerald-500/10 p-2.5 text-emerald-500"
                        >
                            <Database class="size-5" />
                        </div>
                        <div>
                            <CardTitle class="text-base font-semibold">
                                {{ $t('radio.integrations.manual_name') }}
                            </CardTitle>
                            <Badge
                                :variant="
                                    props.form.provider_manual_enabled
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="mt-1"
                            >
                                {{
                                    props.form.provider_manual_enabled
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
                            props.form.provider_manual_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        v-model:checked="props.form.provider_manual_enabled"
                    />
                </CardHeader>
                <CardContent class="pt-0 text-xs text-muted-foreground">
                    {{ $t('radio.integrations.manual_desc') }}
                </CardContent>
            </Card>
        </div>
    </div>
</template>
