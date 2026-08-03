<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Image, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    destroy as bannersDestroy,
    reorder as bannersReorder,
    toggle as bannersToggle,
} from '@/routes/admin/banner/banners';
import BannerFormDialog from './components/BannerFormDialog.vue';
import BannerListItem from './components/BannerListItem.vue';
import type { Banner } from './components/BannerListItem.vue';

const props = defineProps<{
    banners: Banner[];
    maxBanners: number;
}>();

const { t } = useI18n();

const showDialog = ref(false);
const editingBanner = ref<Banner | null>(null);
const isReordering = ref(false);

const isAtLimit = computed(() => props.banners.length >= props.maxBanners);

function openAdd() {
    editingBanner.value = null;
    showDialog.value = true;
}

function openEdit(banner: Banner) {
    editingBanner.value = banner;
    showDialog.value = true;
}

function toggleActive(banner: Banner) {
    router.post(
        bannersToggle.url({ id: banner.id }),
        {},
        { preserveScroll: true },
    );
}

function deleteBanner(banner: Banner) {
    if (confirm(t('banner.banners.confirm_delete'))) {
        router.delete(bannersDestroy.url({ id: banner.id }), {
            preserveScroll: true,
        });
    }
}

function moveUp(banner: Banner, index: number) {
    if (index === 0) {
        return;
    }

    reorderBanners(banner.id, props.banners[index - 1].id);
}

function moveDown(banner: Banner, index: number) {
    if (index === props.banners.length - 1) {
        return;
    }

    reorderBanners(banner.id, props.banners[index + 1].id);
}

function reorderBanners(idA: number, idB: number) {
    const a = props.banners.find((b) => b.id === idA);
    const b = props.banners.find((b) => b.id === idB);

    if (!a || !b) {
        return;
    }

    const orderPayload = props.banners.map((banner) => {
        if (banner.id === idA) {
            return { id: idA, sort_order: b.sort_order };
        }

        if (banner.id === idB) {
            return { id: idB, sort_order: a.sort_order };
        }

        return { id: banner.id, sort_order: banner.sort_order };
    });

    isReordering.value = true;
    router.post(
        bannersReorder.url(),
        { order: orderPayload },
        {
            preserveScroll: true,
            onFinish: () => {
                isReordering.value = false;
            },
        },
    );
}
</script>

<template>
    <div>
        <Head :title="$t('banner.banners.page_title')" />

        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-start justify-between">
                <div>
                    <h1
                        class="text-3xl font-bold tracking-tight text-foreground"
                    >
                        {{ $t('banner.banners.page_title') }}
                    </h1>
                    <p class="text-muted-foreground">
                        {{ $t('banner.banners.manage_subtitle') }}
                    </p>
                </div>
                <Button
                    id="add-banner-btn"
                    :disabled="isAtLimit"
                    @click="openAdd"
                >
                    <Plus class="size-4" />
                    {{ $t('banner.banners.add') }}
                </Button>
            </div>

            <!-- Limit warning -->
            <p v-if="isAtLimit" class="text-sm text-amber-500">
                {{ $t('banner.banners.limit_reached', { max: maxBanners }) }}
            </p>

            <!-- Banner List Card -->
            <Card v-if="banners.length" class="border-border bg-card shadow-sm">
                <CardHeader class="border-b border-border">
                    <CardTitle
                        class="flex items-center gap-2 text-lg font-semibold"
                    >
                        <Image class="size-4 text-muted-foreground" />
                        {{ $t('banner.banners.title') }}
                        <Badge variant="secondary"
                            >{{ banners.length }}/{{ maxBanners }}</Badge
                        >
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="divide-y divide-border">
                        <BannerListItem
                            v-for="(banner, index) in banners"
                            :key="banner.id"
                            :banner="banner"
                            :index="index"
                            :total="banners.length"
                            :is-reordering="isReordering"
                            @move-up="moveUp(banner, index)"
                            @move-down="moveDown(banner, index)"
                            @toggle-active="toggleActive(banner)"
                            @edit="openEdit(banner)"
                            @delete="deleteBanner(banner)"
                        />
                    </div>
                </CardContent>
            </Card>

            <!-- Empty state -->
            <div
                v-else
                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border py-16 text-center"
            >
                <Image class="size-10 text-muted-foreground/40" />
                <p class="mt-3 text-sm font-medium text-muted-foreground">
                    {{ $t('banner.banners.no_banners') }}
                </p>
                <Button class="mt-4" @click="openAdd">
                    <Plus class="size-4" />
                    {{ $t('banner.banners.add') }}
                </Button>
            </div>
        </div>

        <!-- Add/Edit Dialog -->
        <BannerFormDialog v-model:open="showDialog" :banner="editingBanner" />
    </div>
</template>
