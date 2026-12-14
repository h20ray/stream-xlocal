<script setup lang="ts">
import {
    GripVertical,
    Trash2,
    Plus,
    Globe,
    ChevronDown,
    ChevronUp,
} from '@lucide/vue';
import { ref } from 'vue';
import SocialLinkIcon from '@/components/SocialLinkIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    SOCIAL_ICON_OPTIONS,
    SOCIAL_PLATFORM_PRESETS,
    detectSocialPlatform,
} from '@/lib/social';
import type { SocialLink } from '@/types';

const props = defineProps<{
    modelValue: SocialLink[];
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: SocialLink[]): void;
}>();

// Expanded card state tracking
const expandedIds = ref<Record<string, boolean>>({});

function toggleExpand(id: string) {
    expandedIds.value[id] = !expandedIds.value[id];
}

function isExpanded(id: string): boolean {
    return !!expandedIds.value[id];
}

function addLink() {
    const defaultPlatform =
        SOCIAL_PLATFORM_PRESETS.find((p) => p.value === 'custom') ??
        SOCIAL_PLATFORM_PRESETS[SOCIAL_PLATFORM_PRESETS.length - 1];
    const newId = Math.random().toString(36).substring(2, 9);
    const newLink: SocialLink = {
        id: newId,
        icon: defaultPlatform.icon,
        color: defaultPlatform.defaultColor,
        label: '',
        url: '',
    };
    emit('update:modelValue', [...props.modelValue, newLink]);
    expandedIds.value[newId] = true;
}

function removeLink(index: number) {
    const list = [...props.modelValue];
    list.splice(index, 1);
    emit('update:modelValue', list);
}

function onPlatformPresetSelect(index: number, val: string) {
    const preset = SOCIAL_PLATFORM_PRESETS.find((p) => p.value === val);

    if (!preset) {
        return;
    }

    const list = [...props.modelValue];
    list[index] = {
        ...list[index],
        icon: preset.icon,
        color: preset.defaultColor,
        label: preset.value === 'custom' ? '' : preset.label,
    };
    emit('update:modelValue', list);
}

function onUrlChange(index: number, rawUrl: string) {
    const list = [...props.modelValue];
    const current = list[index];
    const detected = detectSocialPlatform(rawUrl);
    const isDefaultIcon = current.icon === 'link' || current.icon === 'globe';

    list[index] = {
        ...current,
        url: rawUrl,
        ...(detected && isDefaultIcon
            ? {
                  icon: detected.icon,
                  color: detected.defaultColor,
                  label:
                      current.label.trim() === ''
                          ? detected.label
                          : current.label,
              }
            : {}),
    };
    emit('update:modelValue', list);
}

function updateLinkField<K extends keyof SocialLink>(
    index: number,
    field: K,
    value: SocialLink[K],
) {
    const list = [...props.modelValue];
    list[index] = {
        ...list[index],
        [field]: value,
    };
    emit('update:modelValue', list);
}

// Drag and drop sorting logic
const dragIndex = ref<number | null>(null);

function onDragStart(index: number, event: DragEvent) {
    dragIndex.value = index;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
    }
}

function onDragEnter(index: number) {
    if (dragIndex.value === null || dragIndex.value === index) {
        return;
    }

    const list = [...props.modelValue];
    const draggedItem = list[dragIndex.value];
    list.splice(dragIndex.value, 1);
    list.splice(index, 0, draggedItem);
    dragIndex.value = index;
    emit('update:modelValue', list);
}

function onDragEnd() {
    dragIndex.value = null;
}
</script>

<template>
    <div class="space-y-4">
        <!-- Header Controls -->
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <Label class="text-base font-semibold text-foreground">
                    {{ $t('radio.stations.social_links_title') }}
                </Label>
                <p class="text-xs text-muted-foreground">
                    {{ $t('radio.stations.social_links_desc') }}
                </p>
            </div>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="gap-1.5 shadow-sm"
                @click="addLink"
            >
                <Plus class="size-4" />
                <span>{{ $t('radio.stations.social_links_add') }}</span>
            </Button>
        </div>

        <!-- Empty State -->
        <div
            v-if="modelValue.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-muted-foreground/20 bg-card p-8 text-center"
        >
            <div
                class="mb-3 flex size-10 items-center justify-center rounded-full bg-muted"
            >
                <Globe class="size-5 text-muted-foreground/60" />
            </div>
            <p class="mb-1 text-sm font-semibold text-foreground">
                {{ $t('radio.stations.social_links_empty') }}
            </p>
            <p class="mb-4 max-w-xs text-xs text-muted-foreground">
                {{ $t('radio.stations.social_links_desc') }}
            </p>
            <Button
                type="button"
                variant="secondary"
                size="sm"
                class="gap-1.5"
                @click="addLink"
            >
                <Plus class="size-4" />
                <span>{{ $t('radio.stations.social_links_add') }}</span>
            </Button>
        </div>

        <!-- Links List -->
        <div v-else class="space-y-3">
            <p
                class="mb-2 flex items-center gap-1.5 text-[10px] font-bold tracking-wider text-muted-foreground/80 uppercase"
            >
                <GripVertical class="size-3.5" />
                {{ $t('radio.stations.social_links_drag_order') }}
            </p>

            <div
                v-for="(link, index) in modelValue"
                :key="link.id"
                class="overflow-hidden rounded-xl border bg-card transition-all duration-200"
                :class="{
                    'scale-[0.99] border-primary opacity-65 shadow-md':
                        dragIndex === index,
                    'border-border shadow-sm hover:border-muted-foreground/20':
                        dragIndex !== index,
                }"
                draggable="true"
                @dragstart="onDragStart(index, $event)"
                @dragover.prevent
                @dragenter="onDragEnter(index)"
                @dragend="onDragEnd"
            >
                <!-- Card Header (Collapsed View) -->
                <div class="flex items-center justify-between gap-4 p-3 md:p-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <!-- Drag Handle -->
                        <div
                            class="shrink-0 cursor-grab p-1 text-muted-foreground/30 hover:text-muted-foreground/70 active:cursor-grabbing"
                        >
                            <GripVertical class="size-4" />
                        </div>

                        <!-- Live Visual Preview of Button -->
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg font-semibold text-white shadow-sm"
                            :style="{
                                backgroundColor: link.color || '#6B7280',
                            }"
                        >
                            <SocialLinkIcon :icon="link.icon" class="size-4" />
                        </div>

                        <!-- Labels & Subtitle -->
                        <div class="min-w-0">
                            <p
                                class="truncate text-sm font-semibold text-foreground"
                            >
                                {{
                                    link.label ||
                                    link.icon ||
                                    $t('radio.stations.social_links_unnamed')
                                }}
                            </p>
                            <p
                                class="max-w-[200px] truncate text-xs text-muted-foreground sm:max-w-xs md:max-w-md"
                            >
                                {{
                                    link.url ||
                                    $t('radio.stations.social_links_no_url')
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- Header Controls -->
                    <div class="flex shrink-0 items-center gap-1">
                        <!-- Toggle Details -->
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-8 gap-1 px-2.5 text-xs hover:bg-muted/80"
                            @click="toggleExpand(link.id)"
                        >
                            <span>{{
                                isExpanded(link.id)
                                    ? $t('common.actions.close')
                                    : $t('common.actions.edit')
                            }}</span>
                            <ChevronUp
                                v-if="isExpanded(link.id)"
                                class="size-3.5 text-muted-foreground"
                            />
                            <ChevronDown
                                v-else
                                class="size-3.5 text-muted-foreground"
                            />
                        </Button>

                        <!-- Delete -->
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8 shrink-0 rounded-lg text-destructive hover:bg-destructive/10 hover:text-destructive"
                            @click="removeLink(index)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>

                <!-- Card Details (Expanded Edit Mode) -->
                <div
                    v-if="isExpanded(link.id)"
                    class="space-y-4 border-t bg-muted/15 p-4"
                >
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <!-- Platform Preset -->
                        <div class="space-y-1.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >{{
                                    $t(
                                        'radio.stations.social_links_platform_preset',
                                    )
                                }}</Label
                            >
                            <Select
                                @update:model-value="
                                    (val) =>
                                        onPlatformPresetSelect(
                                            index,
                                            String(val),
                                        )
                                "
                            >
                                <SelectTrigger class="w-full bg-card">
                                    <SelectValue
                                        :placeholder="
                                            $t(
                                                'radio.stations.social_links_platform',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="plat in SOCIAL_PLATFORM_PRESETS"
                                        :key="plat.value"
                                        :value="plat.value"
                                    >
                                        {{
                                            plat.value === 'custom'
                                                ? $t(
                                                      'radio.stations.social_links_custom_preset',
                                                  )
                                                : plat.label
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Icon Selection -->
                        <div class="space-y-1.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >{{
                                    $t('radio.stations.social_links_icon')
                                }}</Label
                            >
                            <Select
                                :model-value="link.icon"
                                @update:model-value="
                                    (val) =>
                                        updateLinkField(
                                            index,
                                            'icon',
                                            String(val),
                                        )
                                "
                            >
                                <SelectTrigger class="w-full bg-card">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="ico in SOCIAL_ICON_OPTIONS"
                                        :key="ico.value"
                                        :value="ico.value"
                                    >
                                        {{ ico.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Color Customization -->
                        <div class="space-y-1.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >{{
                                    $t('radio.stations.social_links_color')
                                }}</Label
                            >
                            <div class="flex items-center gap-2">
                                <input
                                    type="color"
                                    :value="link.color"
                                    class="size-9 shrink-0 cursor-pointer overflow-hidden rounded-lg border border-border bg-card p-0"
                                    @input="
                                        (e) =>
                                            updateLinkField(
                                                index,
                                                'color',
                                                (e.target as HTMLInputElement)
                                                    .value,
                                            )
                                    "
                                />
                                <Input
                                    :model-value="link.color"
                                    type="text"
                                    class="w-full bg-card font-mono text-xs uppercase"
                                    placeholder="#000000"
                                    @update:model-value="
                                        (val) =>
                                            updateLinkField(
                                                index,
                                                'color',
                                                String(val),
                                            )
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <!-- Label Input -->
                        <div class="space-y-1.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >{{
                                    $t('radio.stations.social_links_label')
                                }}</Label
                            >
                            <Input
                                :model-value="link.label"
                                type="text"
                                :placeholder="
                                    $t(
                                        'radio.stations.social_links_label_placeholder',
                                    )
                                "
                                class="w-full bg-card"
                                @update:model-value="
                                    (val) =>
                                        updateLinkField(
                                            index,
                                            'label',
                                            String(val),
                                        )
                                "
                            />
                        </div>

                        <!-- Link URL Input -->
                        <div class="space-y-1.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >{{
                                    $t('radio.stations.social_links_url')
                                }}</Label
                            >
                            <Input
                                :model-value="link.url"
                                type="text"
                                inputmode="url"
                                :placeholder="
                                    $t(
                                        'radio.stations.social_links_url_placeholder',
                                    )
                                "
                                class="w-full bg-card"
                                @update:model-value="
                                    (val) => onUrlChange(index, String(val))
                                "
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Reset padding and border of native color swatch wrapper */
input[type='color']::-webkit-color-swatch-wrapper {
    padding: 0;
}

/* Remove native border and match parent border radius */
input[type='color']::-webkit-color-swatch {
    border: none;
    border-radius: calc(var(--radius) - 2px);
}

input[type='color']::-moz-color-swatch {
    border: none;
    border-radius: calc(var(--radius) - 2px);
}
</style>
