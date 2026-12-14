<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import {
    AlertCircle,
    Check,
    CheckCircle2,
    History,
    Image as ImageIcon,
    Loader2,
    Music,
    Users,
    Wand2,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    checkDiscoveryStatus,
    discover as discoverAction,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/StationDiscoveryController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const props = defineProps<{
    open: boolean;
    streamUrl?: string;
    apiBaseUrl?: string;
    provider?: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
    (
        e: 'apply',
        config: {
            api_base_url: string;
            station_identifier: string;
            supports_history?: boolean;
            supports_listeners?: boolean;
            supports_artwork?: boolean;
            supports_requests?: boolean;
            supports_metadata?: boolean;
            provider?: string;
        },
    ): void;
}>();

const { t } = useI18n();

const targetUrl = ref('');
const isProbing = ref(false);
const probeError = ref<string | null>(null);
const result = ref<any | null>(null);
const selectedShortcode = ref('');

const discoverHttp = useHttp({
    url: '',
    provider: '' as string | null,
});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            targetUrl.value = props.apiBaseUrl || props.streamUrl || '';
            probeError.value = null;
            result.value = null;
            selectedShortcode.value = '';

            if (targetUrl.value) {
                runProbe();
            }
        }
    },
);

async function runProbe() {
    if (!targetUrl.value || isProbing.value) {
        return;
    }

    isProbing.value = true;
    probeError.value = null;
    result.value = null;

    try {
        discoverHttp.url = targetUrl.value;
        discoverHttp.provider = props.provider || null;

        const startResponse = (await discoverHttp.submit(discoverAction())) as {
            token: string;
            status: string;
        };

        const token = startResponse.token;

        const statusResponse = await fetch(checkDiscoveryStatus.url(token));
        const data = await statusResponse.json();

        if (data.status === 'success' && data.result) {
            result.value = data.result;

            if (data.result.availableStations?.length > 0) {
                const matched = data.result.availableStations.find(
                    (s: any) =>
                        s.shortcode === data.result.station_identifier ||
                        s.id === data.result.station_identifier,
                );
                selectedShortcode.value =
                    matched?.shortcode ||
                    matched?.id ||
                    data.result.availableStations[0].shortcode ||
                    data.result.availableStations[0].id ||
                    '';
            } else {
                selectedShortcode.value = data.result.station_identifier || '';
            }
        } else {
            probeError.value =
                data.error || t('radio.stations.wizard.auto_discovery_failed');
        }
    } catch (e: any) {
        probeError.value =
            e.message || t('radio.stations.wizard.auto_discovery_failed');
    } finally {
        isProbing.value = false;
    }
}

function handleApply() {
    if (!result.value && !targetUrl.value) {
        return;
    }

    const appliedConfig = {
        api_base_url: result.value?.api_base_url || targetUrl.value,
        station_identifier:
            selectedShortcode.value || result.value?.station_identifier || '',
        supports_history: result.value?.supports_history ?? true,
        supports_listeners: result.value?.supports_listeners ?? true,
        supports_artwork: result.value?.supports_artwork ?? true,
        supports_requests: result.value?.supports_requests ?? false,
        supports_metadata: result.value?.supports_metadata ?? true,
        provider:
            result.value?.provider && result.value.provider !== 'unknown'
                ? result.value.provider
                : undefined,
    };

    emit('apply', appliedConfig);
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2">
                    <Wand2 class="size-5 text-primary" />
                    <span>{{
                        $t('radio.stations.auto_config_dialog_title')
                    }}</span>
                </DialogTitle>
                <DialogDescription>
                    {{ $t('radio.stations.auto_config_dialog_desc') }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 py-2">
                <!-- Metadata/Server URL Input -->
                <div class="space-y-2">
                    <Label for="metadata-target-url">{{
                        $t('radio.stations.metadata_server_url')
                    }}</Label>
                    <div class="flex gap-2">
                        <Input
                            id="metadata-target-url"
                            v-model="targetUrl"
                            placeholder="https://stream.xlocal.id or https://radio.tujuhcahaya.com"
                            class="flex-1"
                            @keydown.enter.prevent="runProbe"
                        />
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="isProbing || !targetUrl"
                            @click="runProbe"
                        >
                            <Loader2
                                v-if="isProbing"
                                class="size-4 animate-spin text-primary"
                            />
                            <span v-else>{{
                                $t('radio.stations.probe_server')
                            }}</span>
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.metadata_server_url_hint') }}
                    </p>
                </div>

                <!-- Probing / Loading State -->
                <div
                    v-if="isProbing"
                    class="flex items-center justify-center gap-3 rounded-lg border border-dashed p-6 text-sm text-muted-foreground"
                >
                    <Loader2 class="size-5 animate-spin text-primary" />
                    <span>{{ $t('radio.stations.auto_detecting') }}</span>
                </div>

                <!-- Error State -->
                <div
                    v-else-if="probeError"
                    class="flex items-start gap-3 rounded-lg border border-red-500/20 bg-red-500/10 p-4 text-xs text-red-500"
                >
                    <AlertCircle class="mt-0.5 size-4 shrink-0" />
                    <div>
                        <span class="font-semibold">{{ probeError }}</span>
                    </div>
                </div>

                <!-- Discovered Results Card -->
                <div
                    v-else-if="result"
                    class="space-y-3 rounded-lg border border-border bg-muted/20 p-4 text-xs"
                >
                    <div
                        class="flex items-center justify-between border-b pb-2"
                    >
                        <span class="font-semibold text-foreground">
                            {{
                                result.name ||
                                $t('radio.stations.server_provider')
                            }}
                        </span>
                        <Badge variant="outline" class="text-[10px] uppercase">
                            {{
                                result.provider || props.provider || 'azuracast'
                            }}
                        </Badge>
                    </div>

                    <!-- Station Selector if multiple stations found -->
                    <div
                        v-if="result.availableStations?.length > 1"
                        class="space-y-1.5 pt-1"
                    >
                        <Label class="text-xs font-semibold">{{
                            $t('radio.stations.select_station_shortcode')
                        }}</Label>
                        <Select v-model="selectedShortcode">
                            <SelectTrigger class="h-8 w-full text-xs">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="st in result.availableStations"
                                    :key="st.id || st.shortcode"
                                    :value="st.shortcode || st.id"
                                >
                                    {{ st.name }} ({{ st.shortcode || st.id }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Detected Field Previews -->
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div class="rounded-md border bg-background p-2">
                            <span
                                class="block text-[10px] text-muted-foreground uppercase"
                                >{{ $t('radio.stations.api_base_url') }}</span
                            >
                            <span
                                class="mt-0.5 block truncate font-medium text-foreground"
                            >
                                {{ result.api_base_url || targetUrl }}
                            </span>
                        </div>
                        <div class="rounded-md border bg-background p-2">
                            <span
                                class="block text-[10px] text-muted-foreground uppercase"
                                >{{
                                    $t('radio.stations.identifier_shortcode')
                                }}</span
                            >
                            <span
                                class="mt-0.5 block truncate font-medium text-foreground"
                            >
                                {{
                                    selectedShortcode ||
                                    result.station_identifier ||
                                    '-'
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Detected Capabilities Badges -->
                    <div class="space-y-1.5 pt-2">
                        <span
                            class="block text-[10px] font-semibold text-muted-foreground uppercase"
                        >
                            {{ $t('radio.stations.detected_capabilities') }}
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <Badge
                                :variant="
                                    result.supports_history
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="gap-1 text-[10px]"
                            >
                                <History class="size-3" />
                                <span>History</span>
                                <CheckCircle2
                                    v-if="result.supports_history"
                                    class="ml-0.5 size-2.5"
                                />
                            </Badge>
                            <Badge
                                :variant="
                                    result.supports_listeners
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="gap-1 text-[10px]"
                            >
                                <Users class="size-3" />
                                <span>Listeners</span>
                                <CheckCircle2
                                    v-if="result.supports_listeners"
                                    class="ml-0.5 size-2.5"
                                />
                            </Badge>
                            <Badge
                                :variant="
                                    result.supports_artwork
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="gap-1 text-[10px]"
                            >
                                <ImageIcon class="size-3" />
                                <span>Artwork</span>
                                <CheckCircle2
                                    v-if="result.supports_artwork"
                                    class="ml-0.5 size-2.5"
                                />
                            </Badge>
                            <Badge
                                :variant="
                                    result.supports_requests
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="gap-1 text-[10px]"
                            >
                                <Music class="size-3" />
                                <span>Requests</span>
                                <CheckCircle2
                                    v-if="result.supports_requests"
                                    class="ml-0.5 size-2.5"
                                />
                            </Badge>
                        </div>
                    </div>
                </div>
            </div>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    @click="emit('update:open', false)"
                >
                    {{ $t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="isProbing || (!result && !targetUrl)"
                    @click="handleApply"
                >
                    <Check class="mr-1.5 size-4" />
                    <span>{{ $t('radio.stations.apply_configuration') }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
