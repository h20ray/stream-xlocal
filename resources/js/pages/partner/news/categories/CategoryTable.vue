<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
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

function remove(category: NewsCategoryNode): void {
    if (
        !window.confirm(
            t('news_admin.categories_page.confirm_delete', {
                name: category.name,
            }),
        )
    ) {
        return;
    }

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
    <div class="overflow-hidden rounded-md border border-white/15">
        <table class="w-full text-left text-base">
            <thead class="bg-white/5 text-sm text-white/70">
                <tr>
                    <th scope="col" class="px-4 py-3">
                        {{ $t('news_admin.categories_page.col_name') }}
                    </th>
                    <th scope="col" class="hidden px-4 py-3 sm:table-cell">
                        {{ $t('news_admin.categories_page.col_slug') }}
                    </th>
                    <th scope="col" class="px-4 py-3 text-right">
                        {{ $t('news_admin.categories_page.col_count') }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/10">
                <tr v-if="!categories.length">
                    <td colspan="3" class="px-4 py-8 text-center text-white/60">
                        {{ $t('news_admin.categories_page.empty') }}
                    </td>
                </tr>
                <tr
                    v-for="category in categories"
                    :key="category.id"
                    class="group align-top hover:bg-white/5"
                >
                    <td class="px-4 py-3">
                        <form
                            v-if="editingId === category.id"
                            class="space-y-2"
                            @submit.prevent="saveEdit(category)"
                        >
                            <label
                                :for="`news-cat-name-${category.id}`"
                                class="sr-only"
                                >{{
                                    $t('news_admin.categories_page.name')
                                }}</label
                            >
                            <input
                                :id="`news-cat-name-${category.id}`"
                                v-model="form.name"
                                type="text"
                                maxlength="100"
                                class="h-11 w-full rounded border border-white/20 bg-white px-3 text-gray-900"
                            />
                            <label
                                :for="`news-cat-parent-${category.id}`"
                                class="sr-only"
                                >{{
                                    $t('news_admin.categories_page.parent')
                                }}</label
                            >
                            <select
                                :id="`news-cat-parent-${category.id}`"
                                v-model="form.parent_id"
                                class="h-11 w-full rounded border border-white/20 bg-white px-2 text-gray-900"
                            >
                                <option value="">
                                    {{
                                        $t(
                                            'news_admin.categories_page.parent_none',
                                        )
                                    }}
                                </option>
                                <option
                                    v-for="option in categories.filter(
                                        (item) => item.id !== category.id,
                                    )"
                                    :key="option.id"
                                    :value="option.id"
                                >
                                    {{
                                        '— '.repeat(option.depth) + option.name
                                    }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.name || form.errors.parent_id"
                                class="text-sm text-red-300"
                            >
                                {{ form.errors.name || form.errors.parent_id }}
                            </p>
                            <div class="flex gap-3">
                                <button
                                    type="submit"
                                    class="min-h-10 rounded bg-blue-600 px-4 font-semibold text-white hover:bg-blue-500"
                                    :disabled="form.processing"
                                >
                                    {{ $t('news_admin.categories_page.save') }}
                                </button>
                                <button
                                    type="button"
                                    class="text-blue-300 underline"
                                    @click="editingId = null"
                                >
                                    {{ $t('news_admin.common.cancel') }}
                                </button>
                            </div>
                        </form>
                        <template v-else>
                            <span class="font-semibold text-white"
                                >{{ '— '.repeat(category.depth)
                                }}{{ category.name }}</span
                            >
                            <div
                                class="mt-1 flex gap-3 text-sm md:opacity-0 md:group-focus-within:opacity-100 md:group-hover:opacity-100"
                            >
                                <button
                                    type="button"
                                    class="text-blue-300 underline"
                                    @click="startEdit(category)"
                                >
                                    {{ $t('news_admin.categories_page.edit') }}
                                </button>
                                <button
                                    type="button"
                                    class="text-red-300 underline"
                                    @click="remove(category)"
                                >
                                    {{
                                        $t('news_admin.categories_page.delete')
                                    }}
                                </button>
                            </div>
                        </template>
                    </td>
                    <td class="hidden px-4 py-3 text-white/70 sm:table-cell">
                        {{ category.slug }}
                    </td>
                    <td class="px-4 py-3 text-right text-white/80">
                        {{ category.posts_count }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
