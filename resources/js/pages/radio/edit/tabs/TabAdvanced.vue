<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
    collections: any;
}>();
</script>

<template>
    <div class="space-y-4">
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
    </div>
</template>
