<script setup lang="ts">
import { Loader2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

defineProps<{
    form: any;
    isDiscoveringStream: boolean;
    availableProviders?: Record<string, boolean>;
}>();

const emit = defineEmits<{
    (e: 'autoDiscover'): void;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border py-4">
                <CardTitle>{{
                    $t('radio.stations.streaming_configuration')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.streaming_configuration_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 pt-4">
                <!-- Server Provider Select -->
                <div class="space-y-2">
                    <Label for="server-provider">{{
                        $t('radio.stations.server_provider')
                    }}</Label>
                    <Select v-model="form.provider" @update:model-value="emit('autoDiscover')">
                        <SelectTrigger id="server-provider" class="w-full">
                            <SelectValue :placeholder="$t('radio.stations.server_provider')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-if="availableProviders?.azuracast ?? true"
                                value="azuracast"
                            >
                                {{ $t('radio.stations.wizard.azura_cast_name') }}
                            </SelectItem>
                            <SelectItem
                                v-if="availableProviders?.icecast ?? true"
                                value="icecast"
                            >
                                {{ $t('radio.stations.wizard.icecast_name') }}
                            </SelectItem>
                            <SelectItem
                                v-if="availableProviders?.shoutcast ?? true"
                                value="shoutcast"
                            >
                                {{ $t('radio.stations.wizard.shoutcast_name') }}
                            </SelectItem>
                            <SelectItem
                                v-if="availableProviders?.revma ?? true"
                                value="revma"
                            >
                                {{ $t('radio.stations.wizard.revma_name') }}
                            </SelectItem>
                            <SelectItem
                                v-if="availableProviders?.manual ?? true"
                                value="manual"
                            >
                                {{ $t('radio.stations.wizard.manual_name') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.server_provider_desc') }}
                    </p>
                    <InputError :message="form.errors.provider" />
                </div>

                <div class="space-y-2">
                    <Label for="stream-url">{{
                        $t('radio.stations.stream_url')
                    }}</Label>
                    <Input
                        id="stream-url"
                        v-model="form.stream_url"
                        required
                        @blur="emit('autoDiscover')"
                    />
                    <p
                        v-if="isDiscoveringStream"
                        class="flex items-center gap-1.5 pt-1 text-xs text-muted-foreground"
                    >
                        <Loader2 class="size-3 animate-spin text-primary" />
                        <span>{{ $t('radio.stations.auto_detecting') }}</span>
                    </p>
                    <InputError :message="form.errors.stream_url" />
                </div>

                <!-- API Base URL (For AzuraCast or API supported hosts) -->
                <div v-if="form.provider === 'azuracast' || form.provider === 'revma'" class="space-y-2">
                    <Label for="api-base-url">{{
                        $t('radio.stations.api_base_url')
                    }}</Label>
                    <Input
                        id="api-base-url"
                        v-model="form.api_base_url"
                        :placeholder="$t('radio.stations.wizard.api_base_url_placeholder')"
                    />
                    <InputError :message="form.errors.api_base_url" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="station-id">{{
                            $t('radio.stations.identifier_shortcode')
                        }}</Label>
                        <Input
                            id="station-id"
                            v-model="form.station_identifier"
                        />
                    </div>
                    <div class="space-y-2">
                        <Label for="mount-name">{{
                            $t('radio.stations.mount_point')
                        }}</Label>
                        <Input id="mount-name" v-model="form.mount_name" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="codec">{{
                            $t('radio.stations.codec')
                        }}</Label>
                        <Input id="codec" v-model="form.codec" />
                    </div>
                    <div class="space-y-2">
                        <Label for="bitrate">{{
                            $t('radio.stations.bitrate')
                        }}</Label>
                        <Input
                            id="bitrate"
                            type="number"
                            v-model.number="form.bitrate"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
