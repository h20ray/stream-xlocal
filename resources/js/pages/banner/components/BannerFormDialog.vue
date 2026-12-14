<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Image, Loader2 } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DateTimePicker } from '@/components/ui/date-time-picker';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
    store as bannersStore,
    update as bannersUpdate,
} from '@/routes/admin/banner/banners';
import type { Banner } from './BannerListItem.vue';

const props = defineProps<{
    open: boolean;
    banner: Banner | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'saved'): void;
}>();

const imagePreview = ref<string | null>(null);
let objectUrl: string | null = null;

function revokeObjectUrl(): void {
    if (objectUrl !== null) {
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    }
}

onBeforeUnmount(() => {
    revokeObjectUrl();
});

const form = useForm({
    title: '',
    image: null as File | null,
    image_url: '',
    alt_text: '',
    link_url: '',
    link_target: '_self',
    placement: ['home'] as string[],
    is_active: true,
    starts_at: '',
    ends_at: '',
});

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        if (props.banner) {
            revokeObjectUrl();
            imagePreview.value = props.banner.image_url;
            form.title = props.banner.title;
            form.image = null;
            form.image_url = props.banner.image_url;
            form.alt_text = props.banner.alt_text ?? '';
            form.link_url = props.banner.link_url ?? '';
            form.link_target = props.banner.link_target ?? '_self';
            form.placement = [...props.banner.placement];
            form.is_active = props.banner.is_active;
            form.starts_at = props.banner.starts_at
                ? props.banner.starts_at
                : '';
            form.ends_at = props.banner.ends_at ? props.banner.ends_at : '';
        } else {
            revokeObjectUrl();
            imagePreview.value = null;
            form.reset();
            form.placement = ['home'];
            form.link_target = '_self';
            form.is_active = true;
            form.starts_at = '';
            form.ends_at = '';
        }
    },
    { immediate: true },
);

function handleImageChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    form.image = file;
    revokeObjectUrl();
    objectUrl = URL.createObjectURL(file);
    imagePreview.value = objectUrl;
}

function togglePlacement(page: string) {
    const idx = form.placement.indexOf(page);

    if (idx === -1) {
        form.placement.push(page);
    } else if (form.placement.length > 1) {
        form.placement.splice(idx, 1);
    }
}

function submit() {
    if (props.banner) {
        form.put(bannersUpdate.url({ id: props.banner.id }), {
            forceFormData: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
            },
        });
    } else {
        form.post(bannersStore.url(), {
            forceFormData: true,
            onSuccess: () => {
                emit('update:open', false);
                emit('saved');
            },
        });
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => emit('update:open', val)">
        <DialogContent
            class="max-h-[90vh] max-w-2xl overflow-y-auto border-border bg-card"
        >
            <DialogHeader>
                <DialogTitle class="text-xl font-bold text-foreground">
                    {{
                        banner
                            ? $t('banner.banners.edit')
                            : $t('banner.banners.add')
                    }}
                </DialogTitle>
                <DialogDescription class="sr-only">
                    {{
                        banner
                            ? $t('banner.banners.edit')
                            : $t('banner.banners.add')
                    }}
                </DialogDescription>
            </DialogHeader>

            <form id="banner-form" class="space-y-5" @submit.prevent="submit">
                <!-- Title -->
                <div class="space-y-2">
                    <Label
                        for="banner-title"
                        class="text-sm font-medium text-foreground/90"
                        >{{ $t('banner.banners.title_field') }}</Label
                    >
                    <Input
                        id="banner-title"
                        v-model="form.title"
                        :placeholder="$t('banner.banners.title_placeholder')"
                        required
                    />
                    <p
                        v-if="form.errors.title"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.title }}
                    </p>
                </div>

                <!-- Image Upload -->
                <div class="space-y-2">
                    <Label
                        for="banner-image"
                        class="text-sm font-medium text-foreground/90"
                        >{{ $t('banner.banners.image') }}</Label
                    >
                    <p class="text-xs text-muted-foreground">
                        {{ $t('banner.banners.image_hint') }}
                    </p>

                    <!-- Preview -->
                    <div
                        v-if="imagePreview"
                        class="relative w-full overflow-hidden rounded-lg border bg-muted"
                        style="aspect-ratio: 928 / 252"
                    >
                        <img
                            :src="imagePreview"
                            alt="Preview"
                            class="size-full object-cover"
                        />
                    </div>

                    <!-- Upload area -->
                    <label
                        for="banner-image"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-border p-6 text-muted-foreground transition-colors hover:border-primary/50 hover:text-foreground"
                    >
                        <Image class="size-6" />
                        <span class="text-sm">{{
                            $t('banner.banners.upload_image')
                        }}</span>
                        <input
                            id="banner-image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            class="sr-only"
                            @change="handleImageChange"
                        />
                    </label>
                    <p
                        v-if="form.errors.image"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.image }}
                    </p>
                </div>

                <!-- Alt Text -->
                <div class="space-y-2">
                    <Label
                        for="banner-alt"
                        class="text-sm font-medium text-foreground/90"
                        >{{ $t('banner.banners.alt_text') }}</Label
                    >
                    <Input
                        id="banner-alt"
                        v-model="form.alt_text"
                        :placeholder="$t('banner.banners.alt_text_placeholder')"
                    />
                </div>

                <!-- Link URL + Target -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label
                            for="banner-link"
                            class="text-sm font-medium text-foreground/90"
                            >{{ $t('banner.banners.link_url') }}</Label
                        >
                        <Input
                            id="banner-link"
                            v-model="form.link_url"
                            type="url"
                            :placeholder="
                                $t('banner.banners.link_url_placeholder')
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label
                            for="banner-target"
                            class="text-sm font-medium text-foreground/90"
                            >{{ $t('banner.banners.link_target') }}</Label
                        >
                        <Select v-model="form.link_target">
                            <SelectTrigger id="banner-target" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="_self">{{
                                    $t('banner.banners.link_target_self')
                                }}</SelectItem>
                                <SelectItem value="_blank">{{
                                    $t('banner.banners.link_target_blank')
                                }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Placement -->
                <div class="space-y-2">
                    <Label class="text-sm font-medium text-foreground/90">{{
                        $t('banner.banners.placement')
                    }}</Label>
                    <div class="flex flex-wrap gap-3">
                        <label
                            v-for="page in ['home', 'discover']"
                            :key="page"
                            :for="`placement-${page}`"
                            class="flex cursor-pointer items-center gap-2 rounded-lg border px-4 py-2 transition-colors"
                            :class="{
                                'border-primary bg-primary/10 text-primary':
                                    form.placement.includes(page),
                                'border-border text-muted-foreground':
                                    !form.placement.includes(page),
                            }"
                        >
                            <input
                                :id="`placement-${page}`"
                                type="checkbox"
                                class="sr-only"
                                :checked="form.placement.includes(page)"
                                @change="togglePlacement(page)"
                            />
                            <span class="text-sm font-medium">{{
                                $t(`banner.banners.placement_${page}`)
                            }}</span>
                        </label>
                    </div>
                </div>

                <!-- Schedule: DateTimePickers with Calendar & Clock dropdowns -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label
                            for="banner-starts"
                            class="text-sm font-medium text-foreground/90"
                            >{{ $t('banner.banners.starts_at') }}</Label
                        >
                        <DateTimePicker
                            id="banner-starts"
                            v-model="form.starts_at"
                            :placeholder="
                                $t('banner.banners.starts_at_placeholder')
                            "
                        />
                    </div>
                    <div class="space-y-2">
                        <Label
                            for="banner-ends"
                            class="text-sm font-medium text-foreground/90"
                            >{{ $t('banner.banners.ends_at') }}</Label
                        >
                        <DateTimePicker
                            id="banner-ends"
                            v-model="form.ends_at"
                            :placeholder="
                                $t('banner.banners.ends_at_placeholder')
                            "
                        />
                    </div>
                </div>

                <!-- Active toggle -->
                <div class="flex items-center gap-3 pt-1">
                    <Checkbox
                        id="banner-active"
                        :checked="form.is_active"
                        :key="form.is_active ? 'active' : 'inactive'"
                        @update:checked="(val) => (form.is_active = !!val)"
                    />
                    <Label
                        for="banner-active"
                        class="cursor-pointer text-sm font-medium text-foreground/90"
                        >{{ $t('banner.banners.is_active') }}</Label
                    >
                </div>
            </form>

            <DialogFooter class="gap-2">
                <Button variant="outline" @click="emit('update:open', false)">
                    {{ $t('banner.banners.cancel') }}
                </Button>
                <Button
                    type="submit"
                    form="banner-form"
                    :disabled="form.processing"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                    />
                    {{
                        banner
                            ? $t('banner.banners.save_changes')
                            : $t('banner.banners.save')
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
