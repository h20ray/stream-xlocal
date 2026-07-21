<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Image as ImageIcon, Plus } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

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

defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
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
                    {{
                        t('partner.media.subtitle') ||
                        'Manage your station gallery and images.'
                    }}
                </p>
            </div>
            <Button
                class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-5 py-2 text-sm font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
            >
                <Plus class="mr-2 size-4" />
                {{ t('partner.media.upload') || 'Upload Image' }}
            </Button>
        </div>

        <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
            <CardHeader>
                <CardTitle class="text-white">{{
                    t('partner.media.gallery_title') || 'Gallery Images'
                }}</CardTitle>
                <CardDescription class="text-white/40">
                    {{
                        t('partner.media.gallery_desc') ||
                        'These images will be displayed on your public station profile page.'
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="
                        station.gallery_images &&
                        station.gallery_images.length > 0
                    "
                    class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        v-for="image in station.gallery_images"
                        :key="image.id"
                        class="group relative aspect-video overflow-hidden rounded-xl border border-white/10 bg-white/5"
                    >
                        <img
                            :src="image.image_url"
                            :alt="image.caption || ''"
                            class="size-full object-cover transition-transform group-hover:scale-105"
                        />
                        <div
                            v-if="image.caption"
                            class="absolute inset-x-0 bottom-0 truncate bg-black/60 p-2 text-xs"
                        >
                            {{ image.caption }}
                        </div>
                    </div>
                </div>
                <div
                    v-else
                    class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-white/10 bg-white/5 text-white/40"
                >
                    <ImageIcon class="mb-3 size-12 text-white/20" />
                    <p class="text-sm font-medium">
                        {{
                            t('partner.media.no_images') ||
                            'No images uploaded yet.'
                        }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
