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
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
    coverPreview?: string | null;
}>();

const emit = defineEmits<{
    (e: 'fileSelect', event: Event, field: string): void;
    (e: 'removeImage', field: string): void;
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader class="border-b border-border py-4">
            <CardTitle>{{ $t('radio.stations.cover_art') }}</CardTitle>
            <CardDescription>{{
                $t('radio.stations.cover_art_desc')
            }}</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4 pt-4">
            <div class="flex items-start gap-4">
                <div
                    class="relative flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted"
                >
                    <img
                        v-if="coverPreview"
                        :src="coverPreview"
                        alt="Cover Preview"
                        class="size-full object-cover"
                    />
                    <ImageIcon v-else class="size-8 text-muted-foreground/50" />
                </div>
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="relative"
                        >
                            <Upload class="mr-2 size-4" />
                            {{ $t('radio.stations.upload_cover') }}
                            <input
                                type="file"
                                accept="image/*"
                                class="absolute inset-0 cursor-pointer opacity-0"
                                @change="(e) => emit('fileSelect', e, 'cover')"
                            />
                        </Button>
                        <Button
                            v-if="coverPreview"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="text-destructive hover:text-destructive"
                            @click="emit('removeImage', 'cover')"
                        >
                            <Trash2 class="mr-2 size-4" />
                            {{ $t('radio.stations.remove_cover') }}
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('radio.stations.cover_art_hint') }}
                    </p>
                </div>
            </div>

            <div
                class="flex items-center justify-between border-t border-border pt-4"
            >
                <Label
                    for="supports-artwork"
                    class="cursor-pointer font-medium"
                    >{{ $t('radio.stations.supports_artwork_label') }}</Label
                >
                <Checkbox
                    id="supports-artwork"
                    :key="form.supports_artwork ? 'art-on' : 'art-off'"
                    :checked="form.supports_artwork"
                    @update:checked="(v) => (form.supports_artwork = v)"
                />
            </div>
        </CardContent>
    </Card>
</template>
