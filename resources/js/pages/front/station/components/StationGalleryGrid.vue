<script setup lang="ts">
import { ChevronLeft, ChevronRight, X } from '@lucide/vue';
import { onMounted, onUnmounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { GalleryImage } from '../types';

const props = defineProps<{
    gallery: GalleryImage[];
}>();

const selectedIndex = ref<number | null>(null);

function openLightbox(index: number): void {
    selectedIndex.value = index;
}

function closeLightbox(): void {
    selectedIndex.value = null;
}

function nextImage(): void {
    if (selectedIndex.value !== null && props.gallery.length > 0) {
        selectedIndex.value = (selectedIndex.value + 1) % props.gallery.length;
    }
}

function prevImage(): void {
    if (selectedIndex.value !== null && props.gallery.length > 0) {
        selectedIndex.value =
            (selectedIndex.value - 1 + props.gallery.length) %
            props.gallery.length;
    }
}

function handleKeyDown(e: KeyboardEvent): void {
    if (selectedIndex.value === null) {
        return;
    }

    if (e.key === 'Escape') {
        closeLightbox();
    } else if (e.key === 'ArrowRight') {
        nextImage();
    } else if (e.key === 'ArrowLeft') {
        prevImage();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <div>
        <section v-if="gallery.length">
            <h2 class="mb-4 text-lg font-semibold text-foreground">
                {{ $t('front.station.gallery') }}
            </h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <div
                    v-for="(img, idx) in gallery"
                    :key="img.id"
                    class="group relative cursor-pointer overflow-hidden rounded-xl bg-muted"
                    @click="openLightbox(idx)"
                >
                    <img
                        :src="img.url"
                        :alt="img.alt || $t('front.station.gallery')"
                        class="aspect-square w-full object-cover transition-transform duration-300 group-hover:scale-105"
                    />
                    <div
                        class="absolute inset-0 bg-black/0 transition-colors group-hover:bg-black/20"
                    />
                </div>
            </div>

            <!-- Lightbox Modal -->
            <Teleport to="body">
                <div
                    v-if="selectedIndex !== null && gallery[selectedIndex]"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4 backdrop-blur-md"
                    @click.self="closeLightbox"
                >
                    <!-- Close button -->
                    <Button
                        variant="ghost"
                        size="icon"
                        class="absolute top-4 right-4 z-10 size-10 rounded-full text-white hover:bg-white/20"
                        @click="closeLightbox"
                    >
                        <X class="size-6" />
                        <span class="sr-only">{{
                            $t('common.actions.close')
                        }}</span>
                    </Button>

                    <!-- Prev button -->
                    <Button
                        v-if="gallery.length > 1"
                        variant="ghost"
                        size="icon"
                        class="absolute left-4 z-10 size-12 rounded-full text-white hover:bg-white/20"
                        @click.stop="prevImage"
                    >
                        <ChevronLeft class="size-8" />
                        <span class="sr-only">{{
                            $t('common.pagination.previous')
                        }}</span>
                    </Button>

                    <!-- Image container -->
                    <div
                        class="relative max-h-[85vh] max-w-[90vw] overflow-hidden rounded-lg"
                    >
                        <img
                            :src="gallery[selectedIndex].url"
                            :alt="
                                gallery[selectedIndex].alt ||
                                $t('front.station.gallery')
                            "
                            class="max-h-[85vh] max-w-[90vw] object-contain"
                        />
                        <div
                            v-if="gallery[selectedIndex].alt"
                            class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-4 text-center text-sm text-white"
                        >
                            {{ gallery[selectedIndex].alt }}
                        </div>
                    </div>

                    <!-- Next button -->
                    <Button
                        v-if="gallery.length > 1"
                        variant="ghost"
                        size="icon"
                        class="absolute right-4 z-10 size-12 rounded-full text-white hover:bg-white/20"
                        @click.stop="nextImage"
                    >
                        <ChevronRight class="size-8" />
                        <span class="sr-only">{{
                            $t('common.pagination.next')
                        }}</span>
                    </Button>
                </div>
            </Teleport>
        </section>
    </div>
</template>
