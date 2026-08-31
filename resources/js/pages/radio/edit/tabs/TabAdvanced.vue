<script setup lang="ts">
import { Plus, Radio } from '@lucide/vue';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import type { EditFormState } from '@/pages/radio/edit/composables/useStationForm';
import { store as storeNetworkRoute } from '@/routes/admin/radio/networks';

interface Network {
    id: number;
    name: string;
    slug: string;
}

interface CollectionItem {
    id: number;
    name: string;
    description?: string;
}

const props = defineProps<{
    form: EditFormState & { errors: Record<string, string> };
    collections?: { data: CollectionItem[] };
    networks?: Network[];
}>();

const { t } = useI18n();

const localNetworks = ref<Network[]>(props.networks ? [...props.networks] : []);

watch(
    () => props.networks,
    (newVal) => {
        if (newVal) {
            localNetworks.value = [...newVal];
        }
    },
    { deep: true },
);

const isPartOfNetwork = ref(
    Boolean(props.form.network_id && props.form.network_id !== ''),
);

watch(
    () => props.form.network_id,
    (val) => {
        if (val && val !== '') {
            isPartOfNetwork.value = true;
        }
    },
);

function togglePartOfNetwork(checked: boolean | 'indeterminate') {
    const enabled = checked === true;
    isPartOfNetwork.value = enabled;

    if (!enabled) {
        props.form.network_id = '';
        props.form.is_network_parent = false;
    } else if (localNetworks.value.length > 0 && !props.form.network_id) {
        props.form.network_id = String(localNetworks.value[0].id);
    }
}

const isCreateModalOpen = ref(false);
const isCreatingNetwork = ref(false);
const newNetworkName = ref('');

async function handleCreateNetwork() {
    const trimmed = newNetworkName.value.trim();

    if (!trimmed) {
        return;
    }

    isCreatingNetwork.value = true;

    try {
        const response = await fetch(storeNetworkRoute.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':
                    (
                        document.querySelector(
                            'meta[name="csrf-token"]',
                        ) as HTMLMetaElement
                    )?.content || '',
            },
            body: JSON.stringify({
                name: trimmed,
            }),
        });

        const resData = await response.json().catch(() => null);

        if (!response.ok) {
            const errorMsg =
                resData?.errors?.name?.[0] ||
                resData?.message ||
                t('radio.stations.save_failed');
            toast.error(errorMsg);

            return;
        }

        const created: Network = resData.data;

        localNetworks.value.push(created);
        props.form.network_id = String(created.id);
        isPartOfNetwork.value = true;
        newNetworkName.value = '';
        isCreateModalOpen.value = false;
        toast.success(t('radio.stations.network_created_success'));
    } catch {
        toast.error(t('radio.stations.save_failed'));
    } finally {
        isCreatingNetwork.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <!-- Radio Network Configuration -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{ $t('radio.stations.radio_network') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.radio_network_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 pt-6">
                <!-- Checkbox: Part of a Network -->
                <div
                    class="flex items-start gap-3 rounded-lg border p-4 transition-colors hover:bg-muted/10"
                >
                    <Checkbox
                        id="is_part_of_network"
                        :checked="isPartOfNetwork"
                        :key="isPartOfNetwork ? 'enabled' : 'disabled'"
                        @update:checked="togglePartOfNetwork"
                    />
                    <div class="space-y-1">
                        <Label
                            for="is_part_of_network"
                            class="cursor-pointer text-sm font-semibold"
                        >
                            {{ $t('radio.stations.part_of_network') }}
                        </Label>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.part_of_network_desc') }}
                        </p>
                    </div>
                </div>

                <!-- Conditional Network Options -->
                <div
                    v-if="isPartOfNetwork"
                    class="space-y-4 rounded-lg border border-border/60 bg-muted/20 p-4 transition-all"
                >
                    <div class="grid gap-2 sm:grid-cols-3 sm:items-end">
                        <div class="space-y-2 sm:col-span-2">
                            <Label
                                for="network_select"
                                class="text-sm font-medium"
                            >
                                {{ $t('radio.stations.select_network') }}
                            </Label>
                            <Select v-model="form.network_id">
                                <SelectTrigger
                                    id="network_select"
                                    class="w-full bg-background"
                                >
                                    <SelectValue
                                        :placeholder="
                                            $t(
                                                'radio.stations.select_network_placeholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="net in localNetworks"
                                        :key="net.id"
                                        :value="String(net.id)"
                                    >
                                        {{ net.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div>
                            <Button
                                type="button"
                                variant="outline"
                                class="w-full gap-1.5"
                                @click="isCreateModalOpen = true"
                            >
                                <Plus class="size-4" />
                                <span>{{
                                    $t('radio.stations.create_network')
                                }}</span>
                            </Button>
                        </div>
                    </div>

                    <!-- Checkbox: Flagship Station -->
                    <div
                        class="flex items-start gap-3 rounded-lg border bg-background p-3"
                    >
                        <Checkbox
                            id="is_network_parent"
                            :checked="form.is_network_parent"
                            :key="
                                form.is_network_parent ? 'enabled' : 'disabled'
                            "
                            @update:checked="
                                (checked: boolean | 'indeterminate') => {
                                    form.is_network_parent = checked === true;
                                }
                            "
                        />
                        <div class="space-y-0.5">
                            <Label
                                for="is_network_parent"
                                class="cursor-pointer text-sm font-medium"
                            >
                                {{ $t('radio.stations.flagship_station') }}
                            </Label>
                            <p class="text-xs text-muted-foreground">
                                {{ $t('radio.stations.flagship_station_desc') }}
                            </p>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Stream Proxy Configuration -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.stream_proxy_config')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.stream_proxy_config_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="pt-6">
                <div
                    class="flex items-start gap-3 rounded-lg border p-4 transition-colors hover:bg-muted/10"
                >
                    <Checkbox
                        id="stream_proxy_enabled"
                        :checked="form.settings_json.stream_proxy_enabled"
                        :key="
                            form.settings_json.stream_proxy_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                        @update:checked="
                            (checked: boolean | 'indeterminate') => {
                                form.settings_json.stream_proxy_enabled =
                                    checked === true;
                            }
                        "
                    />
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <Label
                                for="stream_proxy_enabled"
                                class="cursor-pointer text-sm font-semibold"
                            >
                                {{ $t('radio.stations.enable_stream_proxy') }}
                            </Label>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.enable_stream_proxy_desc') }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Collections Management -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.collections_mapping')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.collections_mapping_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-4">
                <div
                    v-for="col in collections?.data ?? []"
                    :key="col.id"
                    class="flex items-center gap-3 rounded-lg border p-3 hover:bg-muted/10"
                >
                    <Checkbox
                        :id="'col-' + col.id"
                        :checked="form.collections.includes(col.id)"
                        :key="
                            'col-' +
                            col.id +
                            '-' +
                            (form.collections.includes(col.id)
                                ? 'checked'
                                : 'unchecked')
                        "
                        @update:checked="
                            (checked: boolean | 'indeterminate') => {
                                if (checked === true) {
                                    form.collections.push(col.id);
                                } else {
                                    form.collections = form.collections.filter(
                                        (id: number) => id !== col.id,
                                    );
                                }
                            }
                        "
                    />
                    <div>
                        <Label
                            :for="'col-' + col.id"
                            class="cursor-pointer text-sm font-semibold"
                            >{{ col.name }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{
                                col.description ||
                                $t('radio.stations.no_description')
                            }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Quick Create Network Dialog -->
        <Dialog v-model:open="isCreateModalOpen">
            <DialogContent class="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <Radio class="size-5 text-primary" />
                        <span>{{ $t('radio.stations.create_network') }}</span>
                    </DialogTitle>
                    <DialogDescription>
                        {{ $t('radio.stations.create_network_desc') }}
                    </DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-3">
                    <div class="space-y-2">
                        <Label for="quick_network_name">
                            {{ $t('radio.stations.network_name') }}
                        </Label>
                        <Input
                            id="quick_network_name"
                            v-model="newNetworkName"
                            :placeholder="
                                $t('radio.stations.network_name_placeholder')
                            "
                            @keydown.enter.prevent="handleCreateNetwork"
                        />
                    </div>
                </div>
                <DialogFooter class="gap-2 sm:gap-0">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isCreateModalOpen = false"
                    >
                        {{ $t('radio.stations.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="!newNetworkName.trim() || isCreatingNetwork"
                        @click="handleCreateNetwork"
                    >
                        {{ $t('radio.stations.save') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
