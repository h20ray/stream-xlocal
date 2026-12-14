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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

defineProps<{
    form: any;
    siteSettings: any;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.lyrics_settings')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.lyrics_settings_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <Label
                            for="lyrics_enabled"
                            class="cursor-pointer text-sm font-semibold text-foreground"
                            >{{ $t('radio.stations.lyrics_enabled') }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.enable_lyrics_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        id="lyrics_enabled"
                        v-model:checked="form.settings_json.lyrics_enabled"
                        :key="
                            form.settings_json.lyrics_enabled
                                ? 'enabled'
                                : 'disabled'
                        "
                    />
                </div>

                <div class="space-y-2">
                    <Label for="lyrics-provider">{{
                        $t('radio.stations.lyrics_provider')
                    }}</Label>
                    <Select v-model="form.settings_json.lyrics_provider">
                        <SelectTrigger class="w-full">
                            <SelectValue
                                :placeholder="
                                    $t('radio.stations.select_provider')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="auto">{{
                                $t('radio.stations.lyrics_auto')
                            }}</SelectItem>
                            <SelectItem
                                v-if="
                                    (siteSettings as any)?.lyrics_plugin_enabled
                                "
                                value="xlocal"
                                >{{
                                    $t('radio.stations.lyrics_xlocal')
                                }}</SelectItem
                            >
                            <SelectItem value="musixmatch">{{
                                $t('radio.stations.lyrics_musixmatch')
                            }}</SelectItem>
                            <SelectItem value="chartlyrics">{{
                                $t('radio.stations.lyrics_chartlyrics')
                            }}</SelectItem>
                            <SelectItem value="genius">{{
                                $t('radio.stations.lyrics_genius')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div
                    v-if="form.settings_json.lyrics_provider === 'genius'"
                    class="space-y-2"
                >
                    <Label for="lyrics-api-key">{{
                        $t('radio.stations.lyrics_api_key')
                    }}</Label>
                    <Input
                        id="lyrics-api-key"
                        type="password"
                        v-model="form.settings_json.lyrics_api_key"
                        :placeholder="
                            $t('radio.stations.api_credentials_placeholder')
                        "
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.lyrics_api_key_desc') }}
                    </p>
                </div>

                <div
                    v-if="
                        form.settings_json.lyrics_provider === 'auto' ||
                        form.settings_json.lyrics_provider === 'xlocal'
                    "
                    class="space-y-2"
                >
                    <Label for="lyrics-sync-offset">{{
                        $t('radio.stations.lyrics_sync_offset')
                    }}</Label>
                    <Input
                        id="lyrics-sync-offset"
                        type="number"
                        step="0.1"
                        v-model.number="form.settings_json.lyrics_sync_offset"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.lyrics_sync_offset_desc') }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
