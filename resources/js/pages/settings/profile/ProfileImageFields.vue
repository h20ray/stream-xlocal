<script setup lang="ts">
import { Camera, ImagePlus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ImageCropper from '@/components/ImageCropper.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    avatarUrl: string | null;
    bannerUrl: string | null;
    avatarError?: string;
    bannerError?: string;
}>();

const avatar = defineModel<File | null>('avatar', { default: null });
const banner = defineModel<File | null>('banner', { default: null });
const removeAvatar = defineModel<boolean>('removeAvatar', { default: false });
const removeBanner = defineModel<boolean>('removeBanner', { default: false });

const emit = defineEmits<{
    error: [{ kind: 'avatar' | 'banner'; message: string }];
}>();

const { t } = useI18n();

const avatarPreview = ref<string | null>(props.avatarUrl);
const bannerPreview = ref<string | null>(props.bannerUrl);
const avatarCropSrc = ref<string | null>(null);
const bannerCropSrc = ref<string | null>(null);
const showAvatarCropper = ref(false);
const showBannerCropper = ref(false);
const avatarInputRef = ref<HTMLInputElement | null>(null);
const bannerInputRef = ref<HTMLInputElement | null>(null);

const AVATAR_MAX_SIZE = 2 * 1024 * 1024;
const BANNER_MAX_SIZE = 4 * 1024 * 1024;
const VALID_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

function pickImage(event: Event, kind: 'avatar' | 'banner'): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) {
        return;
    }

    const maxSize = kind === 'avatar' ? AVATAR_MAX_SIZE : BANNER_MAX_SIZE;

    if (!VALID_TYPES.includes(file.type)) {
        emit('error', {
            kind,
            message: t('settings.profile.image_invalid_type'),
        });
        target.value = '';

        return;
    }

    if (file.size > maxSize) {
        emit('error', {
            kind,
            message: t('settings.profile.image_too_large'),
        });
        target.value = '';

        return;
    }

    const reader = new FileReader();
    reader.onload = () => {
        if (kind === 'avatar') {
            avatarCropSrc.value = reader.result as string;
            showAvatarCropper.value = true;
        } else {
            bannerCropSrc.value = reader.result as string;
            showBannerCropper.value = true;
        }
    };
    reader.readAsDataURL(file);

    target.value = '';
}

function handleAvatarCrop(data: { file: File; dataUrl: string }): void {
    avatar.value = data.file;
    removeAvatar.value = false;
    avatarPreview.value = data.dataUrl;
    showAvatarCropper.value = false;
}

function handleBannerCrop(data: { file: File; dataUrl: string }): void {
    banner.value = data.file;
    removeBanner.value = false;
    bannerPreview.value = data.dataUrl;
    showBannerCropper.value = false;
}

function removeAvatarImage(): void {
    avatar.value = null;
    removeAvatar.value = true;
    avatarPreview.value = null;
}

function removeBannerImage(): void {
    banner.value = null;
    removeBanner.value = true;
    bannerPreview.value = null;
}
</script>

<template>
    <div class="space-y-6">
        <!-- Avatar -->
        <div class="grid gap-3">
            <Label class="text-sm font-medium">
                {{ $t('settings.profile.avatar_label') }}
            </Label>
            <div class="flex items-center gap-4">
                <div
                    class="flex size-20 items-center justify-center overflow-hidden rounded-2xl border border-border bg-secondary"
                >
                    <img
                        v-if="avatarPreview"
                        :src="avatarPreview"
                        :alt="$t('settings.profile.avatar_label')"
                        class="h-full w-full object-cover"
                    />
                    <Camera v-else class="size-7 text-muted-foreground" />
                </div>
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="gap-1.5"
                            @click="avatarInputRef?.click()"
                        >
                            <ImagePlus class="size-4" />
                            {{ $t('settings.profile.avatar_upload') }}
                        </Button>
                        <Button
                            v-if="avatarPreview"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="gap-1.5 text-destructive"
                            @click="removeAvatarImage"
                        >
                            <Trash2 class="size-4" />
                            {{ $t('settings.profile.avatar_remove') }}
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('settings.profile.avatar_hint') }}
                    </p>
                </div>
                <input
                    ref="avatarInputRef"
                    type="file"
                    accept="image/png,image/jpeg,image/gif,image/webp"
                    class="hidden"
                    :aria-label="$t('settings.profile.avatar_upload')"
                    @change="pickImage($event, 'avatar')"
                />
            </div>
            <InputError :message="props.avatarError" />
        </div>

        <!-- Banner -->
        <div class="grid gap-3">
            <Label class="text-sm font-medium">
                {{ $t('settings.profile.banner_label') }}
            </Label>
            <div
                class="flex h-28 items-center justify-center overflow-hidden rounded-xl border border-border bg-secondary"
            >
                <img
                    v-if="bannerPreview"
                    :src="bannerPreview"
                    :alt="$t('settings.profile.banner_label')"
                    class="h-full w-full object-cover"
                />
                <ImagePlus v-else class="size-7 text-muted-foreground" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="gap-1.5"
                    @click="bannerInputRef?.click()"
                >
                    <ImagePlus class="size-4" />
                    {{ $t('settings.profile.banner_upload') }}
                </Button>
                <Button
                    v-if="bannerPreview"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="gap-1.5 text-destructive"
                    @click="removeBannerImage"
                >
                    <Trash2 class="size-4" />
                    {{ $t('settings.profile.banner_remove') }}
                </Button>
                <span class="text-xs text-muted-foreground">
                    {{ $t('settings.profile.banner_hint') }}
                </span>
            </div>
            <InputError :message="props.bannerError" />
            <input
                ref="bannerInputRef"
                type="file"
                accept="image/png,image/jpeg,image/gif,image/webp"
                class="hidden"
                :aria-label="$t('settings.profile.banner_upload')"
                @change="pickImage($event, 'banner')"
            />
        </div>

        <ImageCropper
            :open="showAvatarCropper"
            :src="avatarCropSrc"
            :aspect-ratio="1"
            :output-width="512"
            :output-height="512"
            :title="$t('settings.profile.avatar_crop_title')"
            :description="$t('settings.profile.avatar_crop_description')"
            @update:open="showAvatarCropper = $event"
            @crop="handleAvatarCrop"
        />

        <ImageCropper
            :open="showBannerCropper"
            :src="bannerCropSrc"
            :aspect-ratio="3"
            :output-width="1600"
            :output-height="533"
            :title="$t('settings.profile.banner_crop_title')"
            :description="$t('settings.profile.banner_crop_description')"
            @update:open="showBannerCropper = $event"
            @crop="handleBannerCrop"
        />
    </div>
</template>
