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
    <div class="space-y-4">
        <!-- Visual Social Media Header Preview -->
        <div class="relative w-full">
            <!-- Cover Banner Card -->
            <div
                class="group relative h-36 w-full overflow-hidden rounded-2xl border border-border bg-gradient-to-br from-muted/80 via-muted/40 to-secondary transition-all sm:h-48"
            >
                <img
                    v-if="bannerPreview"
                    :src="bannerPreview"
                    :alt="$t('settings.profile.banner_label')"
                    class="h-full w-full object-cover"
                />
                <div
                    v-else
                    class="flex h-full w-full flex-col items-center justify-center gap-1 text-muted-foreground/60"
                >
                    <ImagePlus class="size-8" />
                    <span class="text-xs font-medium">{{
                        $t('settings.profile.banner_label')
                    }}</span>
                </div>

                <!-- Hover Overlay for Cover -->
                <div
                    class="absolute inset-0 flex items-center justify-center gap-2 bg-black/40 p-4 opacity-0 backdrop-blur-[2px] transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                >
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        class="gap-1.5 bg-background/90 shadow-md hover:bg-background"
                        @click="bannerInputRef?.click()"
                    >
                        <Camera class="size-4" />
                        <span>{{
                            bannerPreview
                                ? $t('settings.profile.banner_change')
                                : $t('settings.profile.banner_upload')
                        }}</span>
                    </Button>
                    <Button
                        v-if="bannerPreview"
                        type="button"
                        variant="destructive"
                        size="sm"
                        class="gap-1.5 shadow-md"
                        @click="removeBannerImage"
                    >
                        <Trash2 class="size-4" />
                        <span>{{ $t('settings.profile.banner_remove') }}</span>
                    </Button>
                </div>

                <!-- Visible Quick Action Bar on top-right -->
                <div
                    class="absolute top-3 right-3 z-10 flex items-center gap-1.5"
                >
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        class="h-7 gap-1.5 bg-background/80 px-2.5 text-xs shadow-xs backdrop-blur-xs hover:bg-background"
                        @click="bannerInputRef?.click()"
                    >
                        <Camera class="size-3.5" />
                        <span>{{
                            bannerPreview
                                ? $t('settings.profile.banner_change')
                                : $t('settings.profile.banner_upload')
                        }}</span>
                    </Button>
                    <Button
                        v-if="bannerPreview"
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-7 rounded-md bg-background/80 text-destructive backdrop-blur-xs hover:bg-destructive hover:text-destructive-foreground"
                        @click="removeBannerImage"
                        :title="$t('settings.profile.banner_remove')"
                    >
                        <Trash2 class="size-3.5" />
                        <span class="sr-only">{{
                            $t('settings.profile.banner_remove')
                        }}</span>
                    </Button>
                </div>
            </div>

            <!-- Overlapping Profile Avatar -->
            <div
                class="relative -mt-12 ml-4 flex items-end gap-3 sm:-mt-16 sm:ml-6 sm:gap-4"
            >
                <div
                    class="group relative flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-full border-4 border-background bg-secondary shadow-md sm:size-32"
                >
                    <img
                        v-if="avatarPreview"
                        :src="avatarPreview"
                        :alt="$t('settings.profile.avatar_label')"
                        class="h-full w-full object-cover"
                    />
                    <Camera
                        v-else
                        class="size-8 text-muted-foreground/60 sm:size-10"
                    />

                    <!-- Hover/Focus Overlay on Avatar -->
                    <button
                        type="button"
                        class="absolute inset-0 flex cursor-pointer flex-col items-center justify-center bg-black/50 text-white opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                        @click="avatarInputRef?.click()"
                        :aria-label="$t('settings.profile.avatar_upload')"
                    >
                        <Camera class="mb-0.5 size-5" />
                        <span class="text-[10px] font-medium tracking-tight">{{
                            $t('settings.profile.avatar_change')
                        }}</span>
                    </button>
                </div>

                <!-- Avatar Quick Actions & Helper Text -->
                <div class="flex min-w-0 flex-col gap-1.5 pb-1 sm:pb-2">
                    <div class="flex items-center gap-2">
                        <Label class="text-sm font-semibold text-foreground">
                            {{ $t('settings.profile.avatar_label') }}
                        </Label>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 gap-1.5 text-xs font-medium"
                            @click="avatarInputRef?.click()"
                        >
                            <Camera class="size-3.5" />
                            <span>{{
                                $t('settings.profile.avatar_upload')
                            }}</span>
                        </Button>
                        <Button
                            v-if="avatarPreview"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-8 gap-1.5 text-xs text-destructive hover:bg-destructive/10 hover:text-destructive"
                            @click="removeAvatarImage"
                        >
                            <Trash2 class="size-3.5" />
                            <span>{{
                                $t('settings.profile.avatar_remove')
                            }}</span>
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Label for Banner (for screen readers and tests) -->
        <Label class="sr-only">{{ $t('settings.profile.banner_label') }}</Label>

        <!-- Error Messages -->
        <div class="space-y-1 pt-1">
            <InputError :message="props.avatarError" />
            <InputError :message="props.bannerError" />
        </div>

        <!-- Hidden File Inputs -->
        <input
            ref="avatarInputRef"
            type="file"
            accept="image/png,image/jpeg,image/gif,image/webp"
            class="hidden"
            :aria-label="$t('settings.profile.avatar_upload')"
            @change="pickImage($event, 'avatar')"
        />
        <input
            ref="bannerInputRef"
            type="file"
            accept="image/png,image/jpeg,image/gif,image/webp"
            class="hidden"
            :aria-label="$t('settings.profile.banner_upload')"
            @change="pickImage($event, 'banner')"
        />

        <!-- Croppers -->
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
