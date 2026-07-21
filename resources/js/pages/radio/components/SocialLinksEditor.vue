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
import { getSocialIcon } from '@/lib/social';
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

// Standard platforms presets
const platforms = [
    {
        value: 'facebook',
        label: 'Facebook',
        defaultColor: '#1877F2',
        icon: 'facebook',
    },
    {
        value: 'twitter',
        label: 'X / Twitter',
        defaultColor: '#000000',
        icon: 'twitter',
    },
    {
        value: 'instagram',
        label: 'Instagram',
        defaultColor: '#E1306C',
        icon: 'instagram',
    },
    {
        value: 'youtube',
        label: 'YouTube',
        defaultColor: '#FF0000',
        icon: 'youtube',
    },
    {
        value: 'tiktok',
        label: 'TikTok',
        defaultColor: '#010101',
        icon: 'music',
    },
    {
        value: 'discord',
        label: 'Discord',
        defaultColor: '#5865F2',
        icon: 'message-square',
    },
    {
        value: 'telegram',
        label: 'Telegram',
        defaultColor: '#26A5E4',
        icon: 'send',
    },
    {
        value: 'custom',
        label: 'Custom Link',
        defaultColor: '#6B7280',
        icon: 'globe',
    },
];

// Icons select list
const iconOptions = [
    { value: 'facebook', label: 'Facebook' },
    { value: 'twitter', label: 'X / Twitter' },
    { value: 'instagram', label: 'Instagram' },
    { value: 'youtube', label: 'YouTube' },
    { value: 'music', label: 'Music / TikTok' },
    { value: 'message-square', label: 'Chat / Discord' },
    { value: 'send', label: 'Send / Telegram' },
    { value: 'globe', label: 'Globe / Website' },
    { value: 'link', label: 'Link' },
];

function addLink() {
    const defaultPlatform = platforms[7]; // Custom link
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
    const preset = platforms.find((p) => p.value === val);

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
                            <GripVertical class="size-4.5" />
                        </div>

                        <!-- Live Visual Preview of Button -->
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg font-semibold text-white shadow-sm"
                            :style="{
                                backgroundColor: link.color || '#6B7280',
                            }"
                        >
                            <template v-if="link.icon === 'facebook'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-4.5"
                                >
                                    <path
                                        d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'twitter'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-4.5"
                                >
                                    <path
                                        d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'instagram'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    class="size-4.5"
                                >
                                    <rect
                                        width="20"
                                        height="20"
                                        x="2"
                                        y="2"
                                        rx="5"
                                        ry="5"
                                    />
                                    <path
                                        d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"
                                    />
                                    <line
                                        x1="17.5"
                                        x2="17.51"
                                        y1="6.5"
                                        y2="6.5"
                                    />
                                </svg>
                            </template>
                            <template v-else-if="link.icon === 'youtube'">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="currentColor"
                                    class="size-4.5"
                                >
                                    <path
                                        d="M23.498 6.163a3.003 3.003 0 0 0-2.11-2.11C19.53 3.545 12 3.545 12 3.545s-7.53 0-9.388.508a3.003 3.003 0 0 0-2.11 2.11C0 8.017 0 12 0 12s0 3.983.502 5.837a3.003 3.003 0 0 0 2.11 2.11c1.858.507 9.388.507 9.388.507s7.53 0 9.388-.507a3.003 3.003 0 0 0 2.11-2.11C24 15.983 24 12 24 12s0-3.983-.502-5.837zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"
                                    />
                                </svg>
                            </template>
                            <template v-else>
                                <component
                                    :is="getSocialIcon(link.icon)"
                                    class="size-4.5"
                                />
                            </template>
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
                                        v-for="plat in platforms"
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
                                        v-for="ico in iconOptions"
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
                                type="url"
                                :placeholder="
                                    $t(
                                        'radio.stations.social_links_url_placeholder',
                                    )
                                "
                                class="w-full bg-card"
                                @update:model-value="
                                    (val) =>
                                        updateLinkField(
                                            index,
                                            'url',
                                            String(val),
                                        )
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
