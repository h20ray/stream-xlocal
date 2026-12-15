<script setup lang="ts">
import {
    AudioWaveform,
    Check,
    Disc3,
    Flame,
    Globe,
    Headphones,
    Image as ImageIcon,
    Mic,
    Music,
    Podcast,
    Radio,
    Sparkles,
    Speaker,
    Type,
    Upload,
    WandSparkles,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ANDORU_M3_EMBLEM_ICONS } from '@/lib/andoruM3/andoruM3EmblemGenerator';
import type {
    AndoruM3EmblemIconId,
    AndoruM3EmblemShape,
    AndoruM3LogoSourceMode,
} from '@/lib/andoruM3/andoruM3EmblemGenerator';

defineProps<{
    logoPreviewSrc: string | null;
    hasTransparency: boolean;
    logoSourceMode: AndoruM3LogoSourceMode;
    monogramText: string;
    selectedIconId: AndoruM3EmblemIconId;
    emblemShape: AndoruM3EmblemShape;
    stationName?: string | null;
}>();

const emit = defineEmits<{
    (e: 'upload', event: Event): void;
    (e: 'update:logoSourceMode', value: AndoruM3LogoSourceMode): void;
    (e: 'update:monogramText', value: string): void;
    (e: 'update:selectedIconId', value: AndoruM3EmblemIconId): void;
    (e: 'update:emblemShape', value: AndoruM3EmblemShape): void;
    (e: 'autoGenerateMonogram'): void;
}>();

const sourceModes: {
    id: AndoruM3LogoSourceMode;
    labelKey: string;
    icon: Component;
}[] = [
    { id: 'upload', labelKey: 'radio.stations.m3_source_upload', icon: Upload },
    {
        id: 'monogram',
        labelKey: 'radio.stations.m3_source_monogram',
        icon: Type,
    },
    { id: 'icon', labelKey: 'radio.stations.m3_source_icon', icon: Sparkles },
];

const shapeOptions: { id: AndoruM3EmblemShape; labelKey: string }[] = [
    { id: 'squircle', labelKey: 'radio.stations.m3_shape_squircle' },
    { id: 'circle', labelKey: 'radio.stations.m3_shape_circle' },
    { id: 'none', labelKey: 'radio.stations.m3_shape_none' },
];

const iconComponents: Record<AndoruM3EmblemIconId, Component> = {
    radio: Radio,
    mic: Mic,
    headphones: Headphones,
    music: Music,
    disc: Disc3,
    waves: AudioWaveform,
    podcast: Podcast,
    speaker: Speaker,
    sparkles: Sparkles,
    flame: Flame,
    zap: Zap,
    globe: Globe,
};
</script>

<template>
    <div
        class="space-y-3 rounded-2xl border border-border/60 bg-card/60 p-4 shadow-xs"
    >
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <ImageIcon class="size-4 text-primary" />
                <Label class="text-xs font-semibold">
                    {{ $t('radio.stations.m3_logo_source') }}
                </Label>
            </div>
            <span
                v-if="logoPreviewSrc && hasTransparency"
                class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-medium text-emerald-600 dark:text-emerald-400"
            >
                <Check class="size-3" />
                {{ $t('radio.stations.m3_transparent_detected') }}
            </span>
        </div>

        <div class="grid grid-cols-3 gap-1.5">
            <button
                v-for="mode in sourceModes"
                :key="mode.id"
                type="button"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-2 py-1.5 text-xs font-medium shadow-xs transition-all"
                :class="
                    logoSourceMode === mode.id
                        ? 'border-primary bg-primary/10 font-semibold text-primary ring-2 ring-primary/20'
                        : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                "
                @click="emit('update:logoSourceMode', mode.id)"
            >
                <component :is="mode.icon" class="size-3.5 shrink-0" />
                <span class="truncate">{{ $t(mode.labelKey) }}</span>
            </button>
        </div>

        <div class="flex items-start gap-3">
            <div
                class="relative flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-[linear-gradient(45deg,#f0f0f0_25%,transparent_25%),linear-gradient(-45deg,#f0f0f0_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#f0f0f0_75%)] bg-[size:10px_10px] dark:bg-[linear-gradient(45deg,#222_25%,transparent_25%),linear-gradient(-45deg,#222_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#222_75%)]"
            >
                <img
                    v-if="logoPreviewSrc"
                    :src="logoPreviewSrc"
                    class="size-full object-contain p-1"
                    :alt="$t('radio.stations.m3_logo_preview')"
                />
                <ImageIcon v-else class="size-5 text-muted-foreground" />
            </div>

            <div v-if="logoSourceMode === 'upload'" class="flex-1 space-y-1">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="relative w-full cursor-pointer overflow-hidden rounded-xl text-xs font-medium"
                >
                    <Upload class="mr-1.5 size-3.5" />
                    <span>{{ $t('radio.stations.m3_upload_image') }}</span>
                    <input
                        type="file"
                        accept="image/png,image/webp,image/svg+xml,image/jpeg"
                        class="absolute inset-0 cursor-pointer opacity-0"
                        @change="emit('upload', $event)"
                    />
                </Button>
                <p class="text-[10px] text-muted-foreground">
                    {{ $t('radio.stations.m3_upload_hint') }}
                </p>
            </div>

            <div
                v-else-if="logoSourceMode === 'monogram'"
                class="flex-1 space-y-1.5"
            >
                <div class="flex items-center gap-1.5">
                    <Input
                        :model-value="monogramText"
                        maxlength="4"
                        :placeholder="
                            $t('radio.stations.m3_monogram_placeholder')
                        "
                        :aria-label="$t('radio.stations.m3_monogram_label')"
                        class="h-8 rounded-xl text-xs font-bold tracking-wider uppercase"
                        @update:model-value="
                            emit('update:monogramText', String($event))
                        "
                    />
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 shrink-0 gap-1 rounded-xl px-2.5 text-xs"
                        :title="stationName || undefined"
                        @click="emit('autoGenerateMonogram')"
                    >
                        <WandSparkles class="size-3.5 text-primary" />
                        <span>{{ $t('radio.stations.m3_auto_monogram') }}</span>
                    </Button>
                </div>
                <p class="text-[10px] text-muted-foreground">
                    {{ $t('radio.stations.m3_monogram_hint') }}
                </p>
            </div>

            <div v-else class="grid flex-1 grid-cols-6 gap-1.5">
                <button
                    v-for="item in ANDORU_M3_EMBLEM_ICONS"
                    :key="item.id"
                    type="button"
                    class="flex aspect-square items-center justify-center rounded-xl border transition-all"
                    :class="
                        selectedIconId === item.id
                            ? 'border-primary bg-primary/10 text-primary ring-2 ring-primary/20'
                            : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                    "
                    :aria-label="item.id"
                    @click="emit('update:selectedIconId', item.id)"
                >
                    <component :is="iconComponents[item.id]" class="size-4" />
                </button>
            </div>
        </div>

        <div v-if="logoSourceMode !== 'upload'" class="space-y-1.5 pt-0.5">
            <Label class="text-[11px] text-muted-foreground">
                {{ $t('radio.stations.m3_emblem_shape') }}
            </Label>
            <div class="grid grid-cols-3 gap-2">
                <button
                    v-for="shape in shapeOptions"
                    :key="shape.id"
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border px-2.5 py-1.5 text-xs font-medium shadow-xs transition-all"
                    :class="
                        emblemShape === shape.id
                            ? 'border-primary bg-primary/10 font-semibold text-primary ring-2 ring-primary/20'
                            : 'border-border/80 bg-background/50 text-muted-foreground hover:border-foreground/40 hover:text-foreground'
                    "
                    @click="emit('update:emblemShape', shape.id)"
                >
                    {{ $t(shape.labelKey) }}
                </button>
            </div>
        </div>
    </div>
</template>
