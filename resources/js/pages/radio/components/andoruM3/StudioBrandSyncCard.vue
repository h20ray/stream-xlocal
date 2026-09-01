<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

defineProps<{
    syncBrandColor: boolean;
    currentPrimaryHex: string;
}>();

const emit = defineEmits<{
    (e: 'update:syncBrandColor', value: boolean): void;
}>();
</script>

<template>
    <div
        class="flex items-center justify-between rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="space-y-0.5">
            <Label class="text-xs font-semibold">
                {{ $t('radio.stations.m3_sync_station_colors') }}
            </Label>
            <p class="text-[11px] text-muted-foreground">
                {{
                    $t('radio.stations.m3_sync_station_colors_desc', {
                        color: currentPrimaryHex,
                    })
                }}
            </p>
        </div>
        <Checkbox
            :checked="syncBrandColor"
            :key="syncBrandColor ? 'sync-on' : 'sync-off'"
            @update:checked="emit('update:syncBrandColor', Boolean($event))"
        />
    </div>
</template>
