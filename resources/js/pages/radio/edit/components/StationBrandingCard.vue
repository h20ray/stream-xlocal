<script setup lang="ts">
import {
    Image as ImageIcon,
    Info,
    Sparkles,
    Trash2,
    Upload,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

defineProps<{
    logoPreview: string | null;
    bannerPreview: string | null;
}>();

const emit = defineEmits<{
    (e: 'fileSelect', event: Event, field: string): void;
    (e: 'removeImage', field: string): void;
    (e: 'openM3Studio'): void;
}>();
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader
            class="flex flex-row items-center justify-between border-b border-border py-3.5"
        >
            <CardTitle>{{ $t('radio.stations.branding_media') }}</CardTitle>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="h-8 gap-1.5 border-primary/30 text-xs font-semibold text-primary hover:bg-primary/10"
                @click="emit('openM3Studio')"
            >
                <Sparkles class="size-3.5" />
                <span>{{ $t('radio.stations.m3_generator_btn') }}</span>
            </Button>
        </CardHeader>
        <CardContent class="space-y-6 pt-4">
            <!-- Logo Upload -->
            <div class="space-y-2">
                <div class="flex items-center gap-1.5">
                    <Label>{{ $t('radio.stations.logo') }}</Label>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Info
                                class="size-3.5 cursor-help text-muted-foreground"
                            />
                        </TooltipTrigger>
                        <TooltipContent>
                            {{ $t('radio.stations.logo_hint') }}
                        </TooltipContent>
                    </Tooltip>
                </div>
                <div class="flex items-center gap-4">
                    <div
                        class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-border bg-muted shadow-inner"
                    >
                        <img
                            v-if="logoPreview"
                            :src="logoPreview"
                            class="size-full object-cover"
                            :alt="$t('radio.stations.m3_logo_preview')"
                        />
                        <ImageIcon
                            v-else
                            class="size-6 text-muted-foreground"
                        />
                    </div>
                    <div class="flex-1 space-y-1.5">
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="relative cursor-pointer overflow-hidden"
                            >
                                <Upload class="mr-1 size-3" />
                                <span>{{
                                    $t('radio.stations.upload_logo')
                                }}</span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="absolute inset-0 cursor-pointer opacity-0"
                                    @change="emit('fileSelect', $event, 'logo')"
                                />
                            </Button>
                            <Button
                                v-if="logoPreview"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-red-500 hover:text-red-600"
                                @click="emit('removeImage', 'logo')"
                            >
                                <Trash2 class="size-3" />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Banner Upload -->
            <div class="space-y-2">
                <div class="flex items-center gap-1.5">
                    <Label>{{ $t('radio.stations.banner') }}</Label>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Info
                                class="size-3.5 cursor-help text-muted-foreground"
                            />
                        </TooltipTrigger>
                        <TooltipContent>
                            {{ $t('radio.stations.banner_hint') }}
                        </TooltipContent>
                    </Tooltip>
                </div>
                <div class="space-y-3">
                    <div
                        class="flex aspect-video w-full items-center justify-center overflow-hidden rounded-lg border border-border bg-muted shadow-inner"
                    >
                        <img
                            v-if="bannerPreview"
                            :src="bannerPreview"
                            class="size-full object-cover"
                            :alt="$t('radio.stations.m3_banner_preview')"
                        />
                        <ImageIcon
                            v-else
                            class="size-8 text-muted-foreground"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="relative cursor-pointer overflow-hidden"
                        >
                            <Upload class="mr-1 size-3" />
                            <span>{{
                                $t('radio.stations.upload_banner')
                            }}</span>
                            <input
                                type="file"
                                accept="image/*"
                                class="absolute inset-0 cursor-pointer opacity-0"
                                @change="emit('fileSelect', $event, 'banner')"
                            />
                        </Button>
                        <Button
                            v-if="bannerPreview"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="text-red-500 hover:text-red-600"
                            @click="emit('removeImage', 'banner')"
                        >
                            <Trash2 class="size-3" />
                        </Button>
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
