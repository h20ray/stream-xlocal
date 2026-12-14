<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { computed, ref } from 'vue';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectSeparator,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    ANDORU_TEXT_EFFECT_CATEGORIES,
    ANDORU_TEXT_EFFECTS,
    normalizeAndoruTextEffectId,
} from '@/lib/andoruTextFxCatalog';
import type { AndoruTextEffectCategory } from '@/lib/andoruTextFxCatalog';

const props = defineProps<{
    effect?: string | null;
    trigger?: 'hover' | 'click' | 'always' | null;
    stationName: string;
    seedColor?: string | null;
}>();

const emit = defineEmits<{
    'update:effect': [value: string];
    'update:trigger': [value: 'hover' | 'click' | 'always'];
}>();

const previewMode = ref<'hero' | 'compact'>('hero');

const normalizedEffect = computed(() =>
    normalizeAndoruTextEffectId(props.effect),
);

const normalizedTrigger = computed<'hover' | 'click' | 'always'>(
    () => props.trigger || 'always',
);

const effectsByCategory = computed(() =>
    ANDORU_TEXT_EFFECT_CATEGORIES.map((category) => ({
        category,
        items: ANDORU_TEXT_EFFECTS.filter((fx) => fx.category === category),
    })),
);

function categoryLabelKey(category: AndoruTextEffectCategory): string {
    return `radio.stations.title_effect_cat_${category}`;
}
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <!-- Effect Selection -->
            <div class="space-y-2">
                <Label for="title_effect" class="text-sm font-medium">
                    {{ $t('radio.stations.title_effect_select') }}
                </Label>
                <Select
                    :model-value="normalizedEffect"
                    @update:model-value="
                        (val) => emit('update:effect', String(val))
                    "
                >
                    <SelectTrigger id="title_effect" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent class="max-h-80">
                        <SelectItem value="none">
                            {{ $t('common.none') }}
                        </SelectItem>
                        <SelectSeparator />
                        <SelectGroup
                            v-for="group in effectsByCategory"
                            :key="group.category"
                        >
                            <SelectLabel>
                                {{ $t(categoryLabelKey(group.category)) }}
                            </SelectLabel>
                            <SelectItem
                                v-for="fx in group.items"
                                :key="fx.id"
                                :value="fx.id"
                            >
                                {{ fx.name }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>

            <!-- Trigger Mode -->
            <div class="space-y-2">
                <Label for="title_effect_trigger" class="text-sm font-medium">
                    {{ $t('radio.stations.title_effect_trigger') }}
                </Label>
                <Select
                    :model-value="normalizedTrigger"
                    @update:model-value="
                        (val) =>
                            emit(
                                'update:trigger',
                                val as 'hover' | 'click' | 'always',
                            )
                    "
                >
                    <SelectTrigger id="title_effect_trigger" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="always">
                            {{ $t('radio.stations.trigger_always') }}
                        </SelectItem>
                        <SelectItem value="hover">
                            {{ $t('radio.stations.trigger_hover') }}
                        </SelectItem>
                        <SelectItem value="click">
                            {{ $t('radio.stations.trigger_click') }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <!-- Live Preview Stage (always animates live when an effect is selected) -->
        <div
            class="space-y-3 rounded-lg border border-border/80 bg-muted/40 p-4"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <Sparkles class="size-3.5 text-muted-foreground" />
                    <Label
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.stations.title_effect_preview') }}
                    </Label>
                </div>
                <div
                    class="inline-flex rounded-md border border-border bg-background p-0.5 text-xs"
                >
                    <button
                        type="button"
                        class="cursor-pointer rounded-sm px-2.5 py-1 font-medium transition-colors"
                        :class="
                            previewMode === 'hero'
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="previewMode = 'hero'"
                    >
                        {{ $t('radio.stations.title_effect_preview_hero') }}
                    </button>
                    <button
                        type="button"
                        class="cursor-pointer rounded-sm px-2.5 py-1 font-medium transition-colors"
                        :class="
                            previewMode === 'compact'
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="previewMode = 'compact'"
                    >
                        {{ $t('radio.stations.title_effect_preview_compact') }}
                    </button>
                </div>
            </div>

            <div
                class="flex min-h-24 items-center justify-center overflow-visible rounded-md border border-border/50 bg-background/90 p-5 shadow-inner"
            >
                <AndoruTextEffect
                    v-if="normalizedEffect !== 'none'"
                    :text="stationName || $t('common.radio_station')"
                    :effect="normalizedEffect"
                    trigger="always"
                    :custom-class="
                        previewMode === 'hero'
                            ? 'text-2xl font-bold'
                            : 'andoru-fx-compact text-sm font-semibold'
                    "
                    :seed-color="seedColor"
                />
                <span
                    v-else
                    :class="
                        previewMode === 'hero'
                            ? 'text-2xl font-bold text-foreground'
                            : 'text-sm font-semibold text-foreground'
                    "
                >
                    {{ stationName || $t('common.radio_station') }}
                </span>
            </div>
        </div>
    </div>
</template>
