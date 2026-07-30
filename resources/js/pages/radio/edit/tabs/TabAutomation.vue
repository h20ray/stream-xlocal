<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.automation_settings')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.automation_settings_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.health_monitoring_schedule')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'radio.stations.health_monitoring_schedule_desc',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="
                            form.settings_json.health_check_enabled
                        "
                        :key="
                            form.settings_json.health_check_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                    />
                </div>

                <div class="space-y-2">
                    <Label for="health-interval">{{
                        $t('radio.stations.health_probe_interval')
                    }}</Label>
                    <Input
                        id="health-interval"
                        type="number"
                        v-model.number="
                            form.settings_json.health_check_interval
                        "
                    />
                </div>

                <div
                    class="flex items-center justify-between border-t border-b py-4"
                >
                    <div>
                        <label class="text-sm font-semibold text-foreground">{{
                            $t('radio.stations.automatic_metadata_pull')
                        }}</label>
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'radio.stations.automatic_metadata_pull_desc',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox
                        v-model:checked="
                            form.settings_json.metadata_sync_enabled
                        "
                        :key="
                            form.settings_json.metadata_sync_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                    />
                </div>

                <div class="space-y-2">
                    <Label for="metadata-interval">{{
                        $t('radio.stations.metadata_polling_interval')
                    }}</Label>
                    <Input
                        id="metadata-interval"
                        type="number"
                        v-model.number="
                            form.settings_json.metadata_sync_interval
                        "
                    />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
