<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    destroy as destroyCategory,
    update as updateCategory,
} from '@/routes/partner/news/categories';
import type { NewsCategoryNode } from '../types';

const props = defineProps<{
    stationId: number;
    categories: NewsCategoryNode[];
}>();

const { t } = useI18n();

const editingId = ref<number | null>(null);
const form = useForm<{ name: string; parent_id: number | '' }>({
    name: '',
    parent_id: '',
});

const NO_PARENT = 'none';

// Reka Select needs string values; keep the form's number | '' shape.
const parentValue = computed<string>({
    get: () => (form.parent_id === '' ? NO_PARENT : String(form.parent_id)),
    set: (value) => {
        form.parent_id = value === NO_PARENT ? '' : Number(value);
    },
});

function startEdit(category: NewsCategoryNode): void {
    editingId.value = category.id;
    form.clearErrors();
    form.name = category.name;
    form.parent_id = category.parent_id ?? '';
}

function saveEdit(category: NewsCategoryNode): void {
    form.transform((data) => ({
        ...data,
        parent_id: data.parent_id || null,
    })).put(
        updateCategory.url({
            newsStation: props.stationId,
            newsCategory: category.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                editingId.value = null;
            },
        },
    );
}

const categoryToDelete = ref<NewsCategoryNode | null>(null);

function remove(category: NewsCategoryNode): void {
    categoryToDelete.value = null;

    router.delete(
        destroyCategory.url({
            newsStation: props.stationId,
            newsCategory: category.id,
        }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Card class="gap-0 overflow-hidden py-0">
        <Table class="text-sm">
            <TableHeader class="bg-muted/50">
                <TableRow>
                    <TableHead class="px-4 text-sm">
                        {{ $t('news_admin.categories_page.col_name') }}
                    </TableHead>
                    <TableHead class="hidden px-4 text-sm sm:table-cell">
                        {{ $t('news_admin.categories_page.col_slug') }}
                    </TableHead>
                    <TableHead class="px-4 text-right text-sm">
                        {{ $t('news_admin.categories_page.col_count') }}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-if="!categories.length">
                    <TableCell
                        colspan="3"
                        class="px-4 py-8 text-center text-muted-foreground"
                    >
                        {{ $t('news_admin.categories_page.empty') }}
                    </TableCell>
                </TableRow>
                <TableRow
                    v-for="category in categories"
                    :key="category.id"
                    class="align-top"
                >
                    <TableCell class="px-4 py-3 whitespace-normal">
                        <form
                            v-if="editingId === category.id"
                            class="space-y-2"
                            @submit.prevent="saveEdit(category)"
                        >
                            <Label
                                :for="`news-cat-name-${category.id}`"
                                class="sr-only"
                                >{{
                                    $t('news_admin.categories_page.name')
                                }}</Label
                            >
                            <Input
                                :id="`news-cat-name-${category.id}`"
                                v-model="form.name"
                                type="text"
                                maxlength="100"
                            />
                            <Label
                                :for="`news-cat-parent-${category.id}`"
                                class="sr-only"
                                >{{
                                    $t('news_admin.categories_page.parent')
                                }}</Label
                            >
                            <Select v-model="parentValue">
                                <SelectTrigger
                                    :id="`news-cat-parent-${category.id}`"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        :value="NO_PARENT"
                                        class="text-sm"
                                    >
                                        {{
                                            $t(
                                                'news_admin.categories_page.parent_none',
                                            )
                                        }}
                                    </SelectItem>
                                    <SelectItem
                                        v-for="option in categories.filter(
                                            (item) => item.id !== category.id,
                                        )"
                                        :key="option.id"
                                        :value="String(option.id)"
                                        class="text-sm"
                                    >
                                        {{
                                            '— '.repeat(option.depth) +
                                            option.name
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.name || form.errors.parent_id"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.name || form.errors.parent_id }}
                            </p>
                            <div class="flex flex-wrap gap-3">
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    {{ $t('news_admin.categories_page.save') }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    @click="editingId = null"
                                >
                                    {{ $t('news_admin.common.cancel') }}
                                </Button>
                            </div>
                        </form>
                        <template v-else>
                            <span class="font-semibold"
                                >{{ '— '.repeat(category.depth)
                                }}{{ category.name }}</span
                            >
                            <div class="mt-2 flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="text-sm"
                                    @click="startEdit(category)"
                                >
                                    {{ $t('news_admin.categories_page.edit') }}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="text-sm text-destructive hover:text-destructive"
                                    @click="categoryToDelete = category"
                                >
                                    {{
                                        $t('news_admin.categories_page.delete')
                                    }}
                                </Button>
                            </div>
                        </template>
                    </TableCell>
                    <TableCell
                        class="hidden px-4 py-3 text-muted-foreground sm:table-cell"
                    >
                        {{ category.slug }}
                    </TableCell>
                    <TableCell class="px-4 py-3 text-right">
                        {{ category.posts_count }}
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </Card>
    <ConfirmDialog
        :open="categoryToDelete !== null"
        :title="t('news_admin.categories_page.delete')"
        :description="
            categoryToDelete
                ? t('news_admin.categories_page.confirm_delete', {
                      name: categoryToDelete.name,
                  })
                : undefined
        "
        :confirm-label="t('news_admin.categories_page.delete')"
        @update:open="(open) => !open && (categoryToDelete = null)"
        @confirm="categoryToDelete && remove(categoryToDelete)"
    />
</template>
