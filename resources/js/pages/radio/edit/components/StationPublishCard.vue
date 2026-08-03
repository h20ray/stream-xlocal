<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader class="border-b border-border py-4">
            <CardTitle>{{ $t('radio.stations.status_visibility') }}</CardTitle>
        </CardHeader>
        <CardContent class="space-y-4 pt-4">
            <div class="space-y-2">
                <Label for="status">{{ $t('radio.stations.status') }}</Label>
                <Select
                    :key="`status-${form.status}`"
                    :model-value="form.status"
                    @update:model-value="(v) => (form.status = v)"
                >
                    <SelectTrigger id="status" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="published">
                            {{ $t('radio.stations.status_published') }}
                        </SelectItem>
                        <SelectItem value="draft">
                            {{ $t('radio.stations.status_draft') }}
                        </SelectItem>
                        <SelectItem value="inactive">
                            {{ $t('radio.stations.status_inactive') }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <div class="space-y-2">
                <Label for="visibility">{{
                    $t('radio.stations.visibility')
                }}</Label>
                <Select
                    :key="`visibility-${form.visibility}`"
                    :model-value="form.visibility"
                    @update:model-value="(v) => (form.visibility = v)"
                >
                    <SelectTrigger id="visibility" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="public">
                            {{ $t('radio.stations.visibility_public') }}
                        </SelectItem>
                        <SelectItem value="unlisted">
                            {{ $t('radio.stations.visibility_unlisted') }}
                        </SelectItem>
                        <SelectItem value="private">
                            {{ $t('radio.stations.visibility_private') }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </CardContent>
    </Card>
</template>
