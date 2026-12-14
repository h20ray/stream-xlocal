<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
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
import type {
    Category,
    Station,
} from '@/pages/radio/stations/StationTable.vue';

interface QuickEditForm {
    name: string;
    category_id: string | null;
    status: 'draft' | 'published';
    visibility: 'public' | 'private';
    processing: boolean;
    errors: Record<string, string>;
}

interface Props {
    open: boolean;
    station: Station | null;
    form: QuickEditForm;
    categories: Category[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:open', val: boolean): void;
    (e: 'submit'): void;
}>();

const isOpen = computed({
    get: () => props.open,
    set: (val) => emit('update:open', val),
});
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ $t('radio.stations.quick_edit') }}</DialogTitle>
                <DialogDescription>
                    {{ props.station?.name }}
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4 py-2" @submit.prevent="emit('submit')">
                <div class="space-y-1.5">
                    <Label for="quick_name">{{
                        $t('radio.stations.name')
                    }}</Label>
                    <Input
                        id="quick_name"
                        v-model="props.form.name"
                        type="text"
                    />
                    <InputError :message="props.form.errors.name" />
                </div>

                <div class="space-y-1.5">
                    <Label for="quick_category">{{
                        $t('radio.stations.category')
                    }}</Label>
                    <Select v-model="props.form.category_id">
                        <SelectTrigger id="quick_category" class="w-full">
                            <SelectValue
                                :placeholder="$t('radio.stations.category')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="cat in props.categories"
                                :key="cat.id"
                                :value="cat.id.toString()"
                            >
                                {{ cat.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="props.form.errors.category_id" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="quick_status">{{
                            $t('radio.stations.status')
                        }}</Label>
                        <Select v-model="props.form.status">
                            <SelectTrigger id="quick_status" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="draft">Draft</SelectItem>
                                <SelectItem value="published"
                                    >Published</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="quick_visibility">{{
                            $t('radio.stations.visibility')
                        }}</Label>
                        <Select v-model="props.form.visibility">
                            <SelectTrigger id="quick_visibility" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="public">Public</SelectItem>
                                <SelectItem value="private">Private</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <DialogFooter class="pt-4">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isOpen = false"
                    >
                        {{ $t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="props.form.processing">
                        {{ $t('common.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
