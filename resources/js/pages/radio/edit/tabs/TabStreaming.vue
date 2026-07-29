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

defineProps<{
    form: any;
    isDiscoveringStream: boolean;
}>();

const emit = defineEmits<{
    (e: 'autoDiscover'): void;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader>
                <CardTitle>{{
                    $t('radio.stations.streaming_params')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.streaming_params_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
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

                <div class="space-y-2">
                    <Label for="api-base-url">{{
                        $t('radio.stations.api_base_url')
                    }}</Label>
                    <Input id="api-base-url" v-model="form.api_base_url" />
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
