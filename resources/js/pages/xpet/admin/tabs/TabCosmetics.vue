<script setup lang="ts">
import { Plus, Edit2, Trash2, Check } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardHeader,
    CardTitle,
    CardDescription,
    CardContent,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPetCosmeticFormModal from '@/pages/xpet/admin/modals/XPetCosmeticFormModal.vue';
import type { CosmeticItemRow } from '@/pages/xpet/admin/modals/XPetCosmeticFormModal.vue';

const { t } = useI18n();

const props = defineProps<{
    gachaConfig: {
        prices: Record<string, number>;
        refunds: Record<string, number>;
    };
}>();

const items = ref<CosmeticItemRow[]>([]);
const isLoading = ref(false);
const errorMessage = ref<string | null>(null);

const selectedItem = ref<CosmeticItemRow | null>(null);
const showFormModal = ref(false);

// Gacha Matrix Form
const matrixPrices = ref({
    common: props.gachaConfig.prices?.common || 15,
    uncommon: props.gachaConfig.prices?.uncommon || 45,
    rare: props.gachaConfig.prices?.rare || 100,
    epic: props.gachaConfig.prices?.epic || 200,
    legendary: props.gachaConfig.prices?.legendary || 400,
});

const matrixRefunds = ref({
    common: props.gachaConfig.refunds?.common || 10,
    uncommon: props.gachaConfig.refunds?.uncommon || 30,
    rare: props.gachaConfig.refunds?.rare || 75,
    epic: props.gachaConfig.refunds?.epic || 150,
    legendary: props.gachaConfig.refunds?.legendary || 300,
});

const isSavingMatrix = ref(false);
const matrixSavedNotice = ref(false);

let matrixNoticeTimer: ReturnType<typeof setTimeout> | null = null;

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

async function fetchItems() {
    isLoading.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/items?per_page=50', {
            headers: { Accept: 'application/json' },
        });
        const json = await res.json();

        if (res.ok && json.status) {
            items.value = json.data;
        } else {
            errorMessage.value = json.message || t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isLoading.value = false;
    }
}

onMounted(() => {
    fetchItems();
});

onBeforeUnmount(() => {
    if (matrixNoticeTimer) {
        clearTimeout(matrixNoticeTimer);
        matrixNoticeTimer = null;
    }
});

function openCreate() {
    selectedItem.value = null;
    showFormModal.value = true;
}

function openEdit(it: CosmeticItemRow) {
    selectedItem.value = it;
    showFormModal.value = true;
}

async function handleDelete(id: number) {
    if (!confirm(t('xpet.admin.cosmetics.delete_confirm'))) {
        return;
    }

    errorMessage.value = null;

    try {
        const res = await fetch(`/admin/xpet/items/${id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });

        if (res.ok) {
            fetchItems();
        } else {
            const json = await res.json();
            errorMessage.value = json.message || t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    }
}

async function handleSaveMatrix() {
    isSavingMatrix.value = true;
    matrixSavedNotice.value = false;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/gacha-matrix', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                prices: matrixPrices.value,
                refunds: matrixRefunds.value,
            }),
        });

        if (res.ok) {
            matrixSavedNotice.value = true;

            if (matrixNoticeTimer) {
                clearTimeout(matrixNoticeTimer);
            }

            matrixNoticeTimer = setTimeout(() => {
                matrixSavedNotice.value = false;
                matrixNoticeTimer = null;
            }, 3000);
        } else {
            errorMessage.value = t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isSavingMatrix.value = false;
    }
}
</script>

<template>
    <div class="space-y-6">
        <!-- Adoption Gacha Matrix Configuration -->
        <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div>
                    <CardTitle class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.admin.cosmetics.gacha_matrix_title') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.cosmetics.gacha_matrix_desc') }}
                    </CardDescription>
                </div>

                <Button
                    type="button"
                    size="sm"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-xs hover:bg-primary/90"
                    :disabled="isSavingMatrix"
                    @click="handleSaveMatrix"
                >
                    <Check class="mr-1.5 size-3.5" />
                    {{
                        matrixSavedNotice
                            ? $t('common.states.saved')
                            : $t('xpet.admin.cosmetics.save_matrix')
                    }}
                </Button>
            </CardHeader>

            <CardContent>
                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <div
                        v-for="tier in [
                            'common',
                            'uncommon',
                            'rare',
                            'epic',
                            'legendary',
                        ]"
                        :key="tier"
                        class="space-y-2.5 rounded-2xl border border-border/70 bg-muted/20 p-3.5"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                class="size-3 rounded-full"
                                :style="{
                                    backgroundColor:
                                        QUALITY_COLORS[tier] || '#0D9488',
                                }"
                            />
                            <span
                                class="text-xs font-black tracking-wider text-foreground uppercase"
                            >
                                {{ tier }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <Label
                                class="text-[10px] font-bold text-muted-foreground"
                                >{{
                                    $t('xpet.admin.cosmetics.box_price')
                                }}</Label
                            >
                            <Input
                                v-model.number="
                                    matrixPrices[
                                        tier as keyof typeof matrixPrices
                                    ]
                                "
                                type="number"
                                min="1"
                                class="h-8 rounded-xl text-xs font-bold"
                            />
                        </div>

                        <div class="space-y-1">
                            <Label
                                class="text-[10px] font-bold text-muted-foreground"
                                >{{
                                    $t('xpet.admin.cosmetics.duplicate_refund')
                                }}</Label
                            >
                            <Input
                                v-model.number="
                                    matrixRefunds[
                                        tier as keyof typeof matrixRefunds
                                    ]
                                "
                                type="number"
                                min="0"
                                class="h-8 rounded-xl text-xs font-bold"
                            />
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Cosmetic Forge Item Catalog -->
        <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div>
                    <CardTitle class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.admin.cosmetics.catalog_title') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.cosmetics.catalog_desc') }}
                    </CardDescription>
                </div>

                <Button
                    type="button"
                    size="sm"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-xs hover:bg-primary/90"
                    @click="openCreate"
                >
                    <Plus class="mr-1.5 size-3.5" />
                    {{ $t('xpet.admin.cosmetics.add_item') }}
                </Button>
            </CardHeader>

            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead
                            class="border-b border-border/80 bg-muted/40 font-black text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3">
                                    {{ $t('xpet.admin.cosmetics.col_item') }}
                                </th>
                                <th class="px-4 py-3">
                                    {{ $t('xpet.admin.cosmetics.col_type') }}
                                </th>
                                <th class="px-4 py-3">
                                    {{ $t('xpet.admin.cosmetics.col_rarity') }}
                                </th>
                                <th class="px-4 py-3">
                                    {{ $t('xpet.admin.cosmetics.col_price') }}
                                </th>
                                <th class="px-4 py-3">
                                    {{
                                        $t(
                                            'xpet.admin.cosmetics.col_min_streak',
                                        )
                                    }}
                                </th>
                                <th class="px-4 py-3">
                                    {{ $t('xpet.admin.cosmetics.col_stock') }}
                                </th>
                                <th class="px-4 py-3 text-right">
                                    {{ $t('xpet.admin.cosmetics.col_actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-border/40 font-medium text-foreground"
                        >
                            <tr v-if="isLoading">
                                <td
                                    colspan="7"
                                    class="p-8 text-center text-muted-foreground"
                                >
                                    <div
                                        class="inline-block size-6 animate-spin rounded-full border-2 border-primary border-t-transparent"
                                    />
                                </td>
                            </tr>
                            <tr
                                v-for="it in items"
                                :key="it.id"
                                class="transition-colors hover:bg-muted/20"
                            >
                                <td class="px-4 py-3">
                                    <div class="font-bold text-foreground">
                                        {{ it.name }}
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 text-muted-foreground capitalize"
                                >
                                    {{ it.type }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase"
                                        :style="{
                                            color:
                                                QUALITY_COLORS[
                                                    it.rarity.toLowerCase()
                                                ] || '#0D9488',
                                            borderColor: `${QUALITY_COLORS[it.rarity.toLowerCase()] || '#0D9488'}40`,
                                        }"
                                    >
                                        {{ it.rarity }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-amber-500">
                                    {{
                                        $t('xpet.admin.cosmetics.price_value', {
                                            coins: it.price_coins,
                                        })
                                    }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{
                                        it.min_streak_required > 0
                                            ? `${it.min_streak_required}d`
                                            : $t('common.none')
                                    }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{
                                        it.stock === -1
                                            ? $t(
                                                  'xpet.admin.cosmetics.stock_infinite',
                                              )
                                            : it.stock
                                    }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            type="button"
                                            size="icon-sm"
                                            variant="ghost"
                                            class="rounded-xl"
                                            @click="openEdit(it)"
                                        >
                                            <Edit2 class="size-3.5" />
                                        </Button>
                                        <Button
                                            v-if="it.id && it.is_custom"
                                            type="button"
                                            size="icon-sm"
                                            variant="ghost"
                                            class="rounded-xl text-destructive hover:bg-destructive/10"
                                            @click="handleDelete(it.id)"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <!-- Form Modal -->
        <XPetCosmeticFormModal
            v-model:open="showFormModal"
            :item="selectedItem"
            @saved="fetchItems"
        />
    </div>
</template>
