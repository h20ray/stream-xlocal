<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as storeCategory } from '@/routes/partner/news/categories';
import type { NewsCategoryNode } from '../../types';
import SidebarBox from './SidebarBox.vue';

const props = defineProps<{
    stationId: number;
    categories: NewsCategoryNode[];
    canAdd: boolean;
}>();

const selected = defineModel<number[]>({ required: true });

const isAdding = ref(false);
const newName = ref('');
const newParentId = ref<number | ''>('');
const error = ref<string | null>(null);
const processing = ref(false);

/** Reka Select needs string values; '' (no parent) maps to a sentinel. */
const NO_PARENT = 'none';
const parentSelectValue = computed<string>({
    get: () =>
        newParentId.value === '' ? NO_PARENT : String(newParentId.value),
    set: (value) => {
        newParentId.value = value === NO_PARENT ? '' : Number(value);
    },
});

function toggle(id: number, checked: boolean): void {
    selected.value = checked
        ? [...selected.value, id]
        : selected.value.filter((value) => value !== id);
}

function addCategory(): void {
    const name = newName.value.trim();

    if (!name) {
        return;
    }

    processing.value = true;
    error.value = null;

    router.post(
        storeCategory.url(props.stationId),
        { name, parent_id: newParentId.value || null },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['categories', 'flash', 'errors'],
            onSuccess: (page) => {
                const categories = (page.props.categories ??
                    []) as NewsCategoryNode[];
                const created = categories.find(
                    (category) =>
                        category.name === name &&
                        !selected.value.includes(category.id),
                );

                if (created) {
                    selected.value = [...selected.value, created.id];
                }

                newName.value = '';
                newParentId.value = '';
                isAdding.value = false;
            },
            onError: (errors) => {
                error.value = errors.name ?? errors.parent_id ?? null;
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
}
</script>

<template>
    <SidebarBox :title="$t('news_admin.categories_box.title')">
        <p v-if="!categories.length" class="text-muted-foreground">
            {{ $t('news_admin.categories_box.empty') }}
        </p>
        <ul
            v-else
            class="max-h-72 space-y-1 overflow-y-auto rounded-md border bg-muted/40 p-2"
        >
            <li
                v-for="category in categories"
                :key="category.id"
                :style="{ paddingLeft: `${category.depth * 1.25}rem` }"
            >
                <div
                    class="flex min-h-10 items-center gap-3 rounded px-1 hover:bg-muted/50"
                >
                    <Checkbox
                        :id="`news-category-${category.id}`"
                        :key="`${category.id}-${selected.includes(category.id)}`"
                        class="size-5"
                        :model-value="selected.includes(category.id)"
                        @update:model-value="
                            (value) => toggle(category.id, value === true)
                        "
                    />
                    <Label
                        :for="`news-category-${category.id}`"
                        class="flex-1 cursor-pointer py-2 text-base font-normal"
                    >
                        {{ category.name }}
                    </Label>
                </div>
            </li>
        </ul>

        <template v-if="canAdd">
            <Button
                v-if="!isAdding"
                type="button"
                variant="link"
                class="h-auto p-0 text-base underline"
                @click="isAdding = true"
            >
                {{ $t('news_admin.categories_box.add_new') }}
            </Button>
            <form v-else class="space-y-2" @submit.prevent="addCategory">
                <Label for="news-new-category" class="sr-only">{{
                    $t('news_admin.categories_box.new_name')
                }}</Label>
                <Input
                    id="news-new-category"
                    v-model="newName"
                    type="text"
                    maxlength="100"
                    class="h-11 md:text-base"
                    :placeholder="$t('news_admin.categories_box.new_name')"
                />
                <Label for="news-new-category-parent" class="sr-only">{{
                    $t('news_admin.categories_box.parent')
                }}</Label>
                <Select v-model="parentSelectValue">
                    <SelectTrigger
                        id="news-new-category-parent"
                        class="h-11 w-full md:text-base"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem :value="NO_PARENT" class="text-base">
                            {{ $t('news_admin.categories_box.parent_none') }}
                        </SelectItem>
                        <SelectItem
                            v-for="category in categories"
                            :key="category.id"
                            :value="String(category.id)"
                            class="text-base"
                        >
                            {{ '— '.repeat(category.depth) + category.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
                <Button
                    type="submit"
                    variant="outline"
                    class="h-10 text-base"
                    :disabled="processing || !newName.trim()"
                >
                    {{ $t('news_admin.categories_box.add_button') }}
                </Button>
            </form>
        </template>
    </SidebarBox>
</template>
