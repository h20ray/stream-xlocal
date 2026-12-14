<script setup lang="ts">
import { Image as ImageIcon, Trash2, Upload } from '@lucide/vue';
import { Button } from '@/components/ui/button';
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
    coverPreview: string | null;
}>();

const emit = defineEmits<{
    fileSelect: [event: Event, field: string];
    removeImage: [field: string];
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader>
                <CardTitle>{{
                    $t('radio.stations.artwork_settings')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.artwork_settings_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <Label
                            for="supports_artwork"
                            class="cursor-pointer text-sm font-semibold text-foreground"
                            >{{ $t('radio.stations.artwork_enabled') }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.supports_artwork_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        id="supports_artwork"
                        v-model:checked="form.supports_artwork"
                        :key="form.supports_artwork ? 'enabled' : 'disabled'"
                    />
                </div>

                <div class="space-y-2">
                    <Label for="artwork-source">{{
                        $t('radio.stations.artwork_source')
                    }}</Label>
                    <Select
                        :model-value="
                            form.settings_json.artwork_source || 'auto'
                        "
                        @update:model-value="
                            (v) => (form.settings_json.artwork_source = v)
                        "
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue
                                :placeholder="
                                    $t('radio.stations.select_source')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="auto">{{
                                $t('radio.stations.artwork_auto')
                            }}</SelectItem>
                            <SelectItem value="api_base_url">{{
                                $t('radio.stations.artwork_api_base_url')
                            }}</SelectItem>
                            <SelectItem value="itunes">{{
                                $t('radio.stations.artwork_itunes')
                            }}</SelectItem>
                            <SelectItem value="custom">{{
                                $t('radio.stations.artwork_custom')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Fallback Artwork Media Upload & URL -->
                <div class="space-y-3 border-t border-border pt-2">
                    <Label for="default-artwork">{{
                        $t('radio.stations.fallback_artwork_url')
                    }}</Label>

                    <div class="flex items-center gap-4">
                        <div
                            class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="
                                    coverPreview ||
                                    form.settings_json.default_artwork_url
                                "
                                :src="
                                    coverPreview ||
                                    form.settings_json.default_artwork_url
                                "
                                class="size-full object-cover"
                                alt="Fallback artwork preview"
                            />
                            <ImageIcon
                                v-else
                                class="size-6 text-muted-foreground"
                            />
                        </div>
                        <div class="flex-1 space-y-2">
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="relative cursor-pointer overflow-hidden"
                                >
                                    <Upload class="mr-1 size-3" />
                                    <span>{{
                                        $t(
                                            'radio.stations.upload_fallback_artwork',
                                        )
                                    }}</span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            emit('fileSelect', $event, 'cover')
                                        "
                                    />
                                </Button>
                                <Button
                                    v-if="
                                        coverPreview ||
                                        form.settings_json.default_artwork_url
                                    "
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-red-500 hover:text-red-600"
                                    @click="emit('removeImage', 'cover')"
                                >
                                    <Trash2 class="size-3" />
                                </Button>
                            </div>
                            <Input
                                id="default-artwork"
                                v-model="form.settings_json.default_artwork_url"
                                :placeholder="
                                    $t(
                                        'radio.stations.default_artwork_placeholder',
                                    )
                                "
                            />
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
