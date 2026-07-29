<script setup lang="ts">
import { Info, Loader2, Radio as RadioIcon } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
    isDiscovering: boolean;
    discoveryError: string | null;
}>();

const emit = defineEmits<{
    startDiscovery: [];
    goToStep: [step: number];
}>();
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-2 text-center">
            <h2 class="text-xl font-semibold">
                {{ $t('radio.stations.wizard.step_2') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('radio.stations.wizard.step_2_desc') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
            <!-- Left column: inputs -->
            <div class="space-y-4">
                <div class="space-y-2">
                    <Label for="stream-url">{{
                        $t('radio.stations.stream_url')
                    }}</Label>
                    <Input
                        id="stream-url"
                        v-model="form.stream_url"
                        :placeholder="
                            $t('radio.stations.wizard.stream_url_placeholder')
                        "
                        required
                        @blur="emit('startDiscovery')"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.url_hint') }}
                    </p>
                </div>

                <!-- AzuraCast-specific API settings -->
                <div
                    v-if="form.provider === 'azuracast'"
                    class="space-y-4 rounded-lg border border-border bg-muted/20 p-4"
                >
                    <h4
                        class="text-xs font-semibold uppercase tracking-wider text-muted-foreground"
                    >
                        {{ $t('radio.stations.wizard.optional_api_settings') }}
                    </h4>
                    <div class="space-y-2">
                        <Label for="api-base-url">{{
                            $t('radio.stations.api_base_url')
                        }}</Label>
                        <Input
                            id="api-base-url"
                            v-model="form.api_base_url"
                            :placeholder="
                                $t(
                                    'radio.stations.wizard.api_base_url_placeholder',
                                )
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="station-id">{{
                            $t('radio.stations.wizard.station_shortcode')
                        }}</Label>
                        <Input
                            id="station-id"
                            v-model="form.station_identifier"
                            :placeholder="
                                $t(
                                    'radio.stations.wizard.station_shortcode_placeholder',
                                )
                            "
                        />
                    </div>
                </div>
            </div>

            <!-- Right column: status / helpers -->
            <div class="flex flex-col justify-center">
                <div
                    v-if="isDiscovering"
                    class="flex h-full min-h-[200px] flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-border bg-muted/30 py-8"
                >
                    <Loader2 class="size-8 animate-spin text-primary" />
                    <span class="text-sm font-semibold">{{
                        $t('radio.stations.discovering')
                    }}</span>
                    <span
                        class="px-4 text-center text-xs text-muted-foreground"
                        >{{
                            $t('radio.stations.wizard.probing_message')
                        }}</span
                    >
                </div>

                <div
                    v-else-if="discoveryError"
                    class="flex h-full min-h-[200px] items-start gap-3 rounded-lg border border-red-500/20 bg-red-500/10 p-5 text-sm text-red-500"
                >
                    <Info class="mt-0.5 size-5 shrink-0" />
                    <div class="flex-1">
                        <h4 class="text-base font-bold">
                            {{
                                $t(
                                    'radio.stations.wizard.auto_discovery_failed',
                                )
                            }}
                        </h4>
                        <p class="mt-2 text-xs leading-relaxed opacity-90">
                            {{ discoveryError }}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="mt-4 bg-background font-medium text-foreground hover:bg-muted"
                            @click="emit('goToStep', 3)"
                        >
                            {{
                                $t('radio.stations.wizard.configure_manually')
                            }}
                        </Button>
                    </div>
                </div>

                <div
                    v-else
                    class="flex h-full min-h-[200px] flex-col justify-center gap-2 rounded-lg border border-border bg-muted/20 p-5 text-sm"
                >
                    <h4
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <RadioIcon class="size-4 text-primary" />
                        {{
                            $t('radio.stations.wizard.connectivity_validation')
                        }}
                    </h4>
                    <p
                        class="mt-1 text-xs leading-relaxed text-muted-foreground"
                    >
                        {{ $t('radio.stations.wizard.connectivity_desc') }}
                    </p>
                    <p
                        v-if="form.provider === 'azuracast'"
                        class="text-xs leading-relaxed text-muted-foreground"
                    >
                        {{
                            $t(
                                'radio.stations.wizard.connectivity_azuracast_desc',
                            )
                        }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
