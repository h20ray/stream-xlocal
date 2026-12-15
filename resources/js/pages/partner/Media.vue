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
    station_id: number;
    image: File | null;
    caption: string;
}>({
    station_id: props.station.id,
    image: null,
    caption: '',
});

const isUploadDialogOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedFileName = ref('');

const openUploadDialog = () => {
    uploadForm.reset('image', 'caption');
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
                <h2 class="text-2xl font-bold tracking-tight">
                    {{ t('partner.nav.media') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('partner.media.subtitle') }}
                </p>
            </div>
            <Button @click="openUploadDialog">
                <Plus class="mr-2 size-4" />
                {{ t('partner.media.upload') }}
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>{{ t('partner.media.gallery_title') }}</CardTitle>
                <CardDescription>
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
                        class="group relative aspect-video overflow-hidden rounded-xl border bg-muted/50"
                    >
                        <img
                            :src="image.image_url"
                            :alt="image.caption || station.name"
                            class="size-full object-cover transition-transform group-hover:scale-105"
                        />
                        <div
                            v-if="image.caption"
                            class="absolute inset-x-0 bottom-0 truncate bg-black/60 p-2 text-xs text-white"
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
                    class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed bg-muted/30"
                >
                    <ImageIcon class="mb-3 size-12 text-muted-foreground/60" />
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
                        <Button
                            type="button"
                            variant="outline"
                            class="h-20 w-full border-dashed text-muted-foreground"
                            @click="fileInputRef?.click()"
                        >
                            {{
                                selectedFileName ||
                                t('partner.media.choose_image')
                            }}
                        </Button>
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
