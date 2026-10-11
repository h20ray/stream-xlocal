<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Image as ImageIcon, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    deleteGalleryImage as destroyGalleryImage,
    uploadGalleryImage,
} from '@/actions/Modules/Radio/Http/Controllers/Partner/PartnerDashboardController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface GalleryImage {
    id: number;
    image_url: string;
    caption: string | null;
}

interface StationProps {
    id: number;
    name: string;
    gallery_images?: GalleryImage[];
}

const props = defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();

const uploadForm = useForm<{
    image: File | null;
    caption: string;
}>({
    image: null,
    caption: '',
});

const isUploadDialogOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedFileName = ref('');

const openUploadDialog = () => {
    uploadForm.reset();
    selectedFileName.value = '';
    isUploadDialogOpen.value = true;
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    uploadForm.image = file;
    selectedFileName.value = file?.name ?? '';
};

const submitUpload = () => {
    uploadForm.post(uploadGalleryImage.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isUploadDialogOpen.value = false;
        },
    });
};

const imageToRemove = ref<GalleryImage | null>(null);
const isRemoveDialogOpen = ref(false);

const confirmRemove = (image: GalleryImage) => {
    imageToRemove.value = image;
    isRemoveDialogOpen.value = true;
};

const executeRemove = () => {
    if (!imageToRemove.value) {
        return;
    }

    router.delete(
        destroyGalleryImage.url({ galleryImage: imageToRemove.value.id }),
        {
            preserveScroll: true,
            onSuccess: () => {
                isRemoveDialogOpen.value = false;
                imageToRemove.value = null;
            },
        },
    );
};

const hasImages = (props.station.gallery_images?.length ?? 0) > 0;
</script>

<template>
    <Head :title="t('partner.nav.media')" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-white">
                    {{ t('partner.nav.media') }}
                </h2>
                <p class="text-sm text-white/50">
                    {{ t('partner.media.subtitle') }}
                </p>
            </div>
            <Button
                class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-5 py-2 text-sm font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
                @click="openUploadDialog"
            >
                <Plus class="mr-2 size-4" />
                {{ t('partner.media.upload') }}
            </Button>
        </div>

        <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
            <CardHeader>
                <CardTitle class="text-white">{{
                    t('partner.media.gallery_title')
                }}</CardTitle>
                <CardDescription class="text-white/40">
                    {{ t('partner.media.gallery_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="hasImages"
                    class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        v-for="image in station.gallery_images"
                        :key="image.id"
                        class="group relative aspect-video overflow-hidden rounded-xl border border-white/10 bg-white/5"
                    >
                        <img
                            :src="image.image_url"
                            :alt="image.caption || station.name"
                            class="size-full object-cover transition-transform group-hover:scale-105"
                        />
                        <div
                            v-if="image.caption"
                            class="absolute inset-x-0 bottom-0 truncate bg-black/60 p-2 text-xs"
                        >
                            {{ image.caption }}
                        </div>
                        <Button
                            variant="destructive"
                            size="icon"
                            class="absolute top-2 right-2 size-8 opacity-0 transition-opacity group-hover:opacity-100"
                            :aria-label="t('partner.media.delete_image')"
                            @click="confirmRemove(image)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
                <div
                    v-else
                    class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-white/10 bg-white/5 text-white/40"
                >
                    <ImageIcon class="mb-3 size-12 text-white/20" />
                    <p class="text-sm font-medium">
                        {{ t('partner.media.no_images') }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- Upload dialog -->
        <Dialog
            :open="isUploadDialogOpen"
            @update:open="(open: boolean) => (isUploadDialogOpen = open)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        t('partner.media.upload_title')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{ t('partner.media.upload_desc') }}
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitUpload">
                    <div class="space-y-2">
                        <Label for="gallery-image">{{
                            t('partner.media.image')
                        }}</Label>
                        <input
                            id="gallery-image"
                            ref="fileInputRef"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="hidden"
                            @change="handleFileChange"
                        />
                        <button
                            type="button"
                            class="flex h-20 w-full items-center justify-center rounded-lg border border-dashed border-white/20 bg-white/5 text-sm text-white/50 transition-colors hover:border-white/40 hover:text-white/80"
                            @click="fileInputRef?.click()"
                        >
                            {{
                                selectedFileName ||
                                t('partner.media.choose_image')
                            }}
                        </button>
                        <InputError :message="uploadForm.errors.image" />
                    </div>

                    <div class="space-y-2">
                        <Label for="gallery-caption">{{
                            t('partner.media.caption')
                        }}</Label>
                        <Input
                            id="gallery-caption"
                            v-model="uploadForm.caption"
                            type="text"
                            :placeholder="
                                t('partner.media.caption_placeholder')
                            "
                            class="border-white/10 bg-white/5 text-white placeholder:text-white/30"
                        />
                        <InputError :message="uploadForm.errors.caption" />
                    </div>

                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">
                                {{ t('common.actions.cancel') }}
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            :disabled="
                                uploadForm.processing || !uploadForm.image
                            "
                        >
                            {{ t('partner.media.upload_btn') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete confirmation -->
        <Dialog
            :open="isRemoveDialogOpen"
            @update:open="(open: boolean) => (isRemoveDialogOpen = open)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        t('partner.media.delete_title')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{ t('partner.media.delete_desc') }}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="outline">
                            {{ t('common.actions.cancel') }}
                        </Button>
                    </DialogClose>
                    <Button variant="destructive" @click="executeRemove">
                        {{ t('partner.media.delete_image') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
