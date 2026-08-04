<script setup lang="ts">
import { Radio } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import type { StationOverview } from './useHarvesterReport';

defineProps<{
    stations: StationOverview[];
    formatDate: (value: string) => string;
}>();
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-border">
        <table class="w-full text-left text-xs">
            <thead
                class="border-b border-border bg-muted/50 text-[10px] font-semibold text-muted-foreground uppercase"
            >
                <tr>
                    <th class="p-3">
                        {{ $t('radio.plugins.auto_probe.col_station') }}
                    </th>
                    <th class="p-3">
                        {{ $t('radio.plugins.auto_probe.col_scope') }}
                    </th>
                    <th class="p-3">
                        {{ $t('radio.plugins.auto_probe.col_last_sync') }}
                    </th>
                    <th class="p-3">
                        {{ $t('radio.plugins.auto_probe.col_now_playing') }}
                    </th>
                    <th class="p-3 text-right">
                        {{ $t('radio.plugins.auto_probe.col_listeners') }}
                    </th>
                    <th class="p-3 text-right">
                        {{ $t('radio.plugins.auto_probe.col_total_harvests') }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr v-if="stations.length === 0">
                    <td
                        colspan="6"
                        class="p-6 text-center text-xs text-muted-foreground"
                    >
                        {{ $t('radio.plugins.auto_probe.no_stations_found') }}
                    </td>
                </tr>
                <tr
                    v-for="st in stations"
                    :key="st.id"
                    class="hover:bg-muted/20"
                >
                    <td class="flex items-center gap-2 p-3 font-medium">
                        <img
                            v-if="st.logo_url"
                            :src="st.logo_url"
                            class="size-6 rounded-md border border-border object-cover"
                        />
                        <div
                            v-else
                            class="flex size-6 items-center justify-center rounded-md bg-muted text-muted-foreground"
                        >
                            <Radio class="size-3" />
                        </div>
                        <span>{{ st.name }}</span>
                    </td>
                    <td class="p-3">
                        <Badge
                            v-if="st.is_in_scope"
                            variant="outline"
                            class="border-emerald-500/30 bg-emerald-500/10 text-[10px] text-emerald-500"
                        >
                            {{ $t('radio.plugins.auto_probe.scope_included') }}
                        </Badge>
                        <Badge
                            v-else
                            variant="outline"
                            class="border-muted text-[10px] text-muted-foreground"
                        >
                            {{ $t('radio.plugins.auto_probe.scope_excluded') }}
                        </Badge>
                    </td>
                    <td class="p-3 text-muted-foreground">
                        {{
                            st.last_metadata_sync
                                ? formatDate(st.last_metadata_sync)
                                : $t('radio.plugins.auto_probe.never_synced')
                        }}
                    </td>
                    <td class="p-3">
                        <div class="max-w-[220px] truncate">
                            <span class="font-semibold text-foreground">{{
                                st.current_song.title
                            }}</span>
                            <span
                                v-if="
                                    st.current_song.artist &&
                                    st.current_song.artist !== '—'
                                "
                                class="text-muted-foreground"
                            >
                                – {{ st.current_song.artist }}</span
                            >
                        </div>
                    </td>
                    <td class="p-3 text-right font-medium">
                        {{ st.current_song.listeners.toLocaleString() }}
                    </td>
                    <td class="p-3 text-right font-bold text-foreground">
                        {{ st.total_harvests.toLocaleString() }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
