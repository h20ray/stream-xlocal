<script setup lang="ts">
import { useId } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

defineProps<{
    syncBrandColor: boolean;
    currentPrimaryHex: string;
}>();

const syncBrandColorId = `m3_sync_brand_color-${useId()}`;

const emit = defineEmits<{
    (e: 'update:syncBrandColor', value: boolean): void;
}>();
</script>

<template>
    <div
        class="flex items-center justify-between rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="space-y-0.5">
            <Label
                :for="syncBrandColorId"
                class="cursor-pointer text-xs font-semibold"
            >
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
            :id="syncBrandColorId"
            :checked="syncBrandColor"
            :key="syncBrandColor ? 'sync-on' : 'sync-off'"
            @update:checked="emit('update:syncBrandColor', Boolean($event))"
        />
    </div>
</template>
