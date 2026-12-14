<script setup lang="ts">
import { Sparkles, Check } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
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
import { QUALITY_ORDER } from '@/components/xpet/data/constants';

export interface CosmeticItemRow {
    id?: number;
    name: string;
    item_key?: string;
    type: string;
    rarity: string;
    price_coins: number;
    min_streak_required: number;
    stock: number;
    is_custom: boolean;
    is_active: boolean;
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        item?: CosmeticItemRow | null;
    }>(),
    {
        open: false,
        item: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'saved'): void;
}>();

const formName = ref('');
const formType = ref('accessory');
const formRarity = ref('common');
const formPrice = ref(20);
const formMinStreak = ref(0);
const formStock = ref(-1);
const formActive = ref(true);

const isSaving = ref(false);
const errorMessage = ref<string | null>(null);

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

watch(
    () => props.item,
    (it) => {
        if (it) {
            formName.value = it.name || '';
            formType.value = it.type || 'accessory';
            formRarity.value = it.rarity || 'common';
            formPrice.value = it.price_coins || 0;
            formMinStreak.value = it.min_streak_required || 0;
            formStock.value = it.stock ?? -1;
            formActive.value = Boolean(it.is_active);
        } else {
            formName.value = '';
            formType.value = 'accessory';
            formRarity.value = 'common';
            formPrice.value = 20;
            formMinStreak.value = 0;
            formStock.value = -1;
            formActive.value = true;
        }

        errorMessage.value = null;
    },
    { immediate: true },
);

async function handleSave() {
    isSaving.value = true;
    errorMessage.value = null;
    const isEdit = Boolean(props.item?.id);
    const url = isEdit
        ? `/admin/xpet/items/${props.item?.id}`
        : '/admin/xpet/items';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                name: formName.value,
                type: formType.value,
                rarity: formRarity.value,
                price_coins: formPrice.value,
                min_streak_required: formMinStreak.value,
                stock: formStock.value,
                is_custom: true,
                is_active: formActive.value,
            }),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            emit('saved');
            emit('update:open', false);
        } else {
            errorMessage.value = json.message || 'Save failed';
        }
    } catch (e: any) {
        errorMessage.value = e.message || 'Network error';
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="max-w-md overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 items-center justify-center rounded-xl bg-primary/15 text-primary"
                    >
                        <Sparkles class="size-5" />
                    </div>
                    <div>
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{
                                item?.id
                                    ? $t('xpet.admin.cosmetics.edit_item')
                                    : $t('xpet.admin.cosmetics.create_item')
                            }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ $t('xpet.admin.cosmetics.form_desc') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div
                v-if="errorMessage"
                class="mx-6 mt-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <div class="space-y-3.5 p-6">
                <div class="space-y-1.5">
                    <Label class="text-xs font-bold">{{
                        $t('xpet.admin.cosmetics.item_name')
                    }}</Label>
                    <Input
                        v-model="formName"
                        type="text"
                        placeholder="e.g. NeonVisor"
                        class="rounded-2xl"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.cosmetics.type')
                        }}</Label>
                        <Select v-model="formType">
                            <SelectTrigger class="w-full rounded-2xl">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent class="rounded-2xl">
                                <SelectItem value="accessory"
                                    >Accessory (Hat)</SelectItem
                                >
                                <SelectItem value="emote">Emote</SelectItem>
                                <SelectItem value="skin">Skin</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.cosmetics.rarity')
                        }}</Label>
                        <Select v-model="formRarity">
                            <SelectTrigger class="w-full rounded-2xl">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent class="rounded-2xl">
                                <SelectItem
                                    v-for="r in QUALITY_ORDER"
                                    :key="r"
                                    :value="r"
                                >
                                    {{ r }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.cosmetics.price_coins')
                        }}</Label>
                        <Input
                            v-model.number="formPrice"
                            type="number"
                            min="0"
                            class="rounded-2xl"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.cosmetics.min_streak')
                        }}</Label>
                        <Input
                            v-model.number="formMinStreak"
                            type="number"
                            min="0"
                            class="rounded-2xl"
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold"
                        >{{ $t('xpet.admin.cosmetics.stock') }} (-1 for
                        infinite)</Label
                    >
                    <Input
                        v-model.number="formStock"
                        type="number"
                        class="rounded-2xl"
                    />
                </div>
            </div>

            <DialogFooter class="border-t border-border bg-muted/20 p-4">
                <Button
                    type="button"
                    variant="outline"
                    class="rounded-2xl"
                    @click="$emit('update:open', false)"
                >
                    {{ $t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="isSaving || !formName"
                    @click="handleSave"
                >
                    <Check class="mr-1.5 size-4" />
                    {{ $t('common.actions.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
