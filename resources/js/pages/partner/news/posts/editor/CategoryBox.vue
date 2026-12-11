<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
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
        <p v-if="!categories.length" class="text-white/60">
            {{ $t('news_admin.categories_box.empty') }}
        </p>
        <ul
            v-else
            class="max-h-72 space-y-1 overflow-y-auto rounded border border-white/10 bg-gray-950/50 p-2"
        >
            <li
                v-for="category in categories"
                :key="category.id"
                :style="{ paddingLeft: `${category.depth * 1.25}rem` }"
            >
                <label
                    class="flex min-h-10 cursor-pointer items-center gap-3 rounded px-1 hover:bg-white/5"
                >
                    <input
                        type="checkbox"
                        class="size-5 accent-blue-500"
                        :checked="selected.includes(category.id)"
                        @change="
                            toggle(
                                category.id,
                                ($event.target as HTMLInputElement).checked,
                            )
                        "
                    />
                    <span>{{ category.name }}</span>
                </label>
            </li>
        </ul>

        <template v-if="canAdd">
            <button
                v-if="!isAdding"
                type="button"
                class="text-blue-300 underline hover:text-blue-200"
                @click="isAdding = true"
            >
                {{ $t('news_admin.categories_box.add_new') }}
            </button>
            <form v-else class="space-y-2" @submit.prevent="addCategory">
                <label for="news-new-category" class="sr-only">{{
                    $t('news_admin.categories_box.new_name')
                }}</label>
                <input
                    id="news-new-category"
                    v-model="newName"
                    type="text"
                    maxlength="100"
                    class="h-11 w-full rounded border border-white/30 bg-white px-3 text-base text-gray-900"
                    :placeholder="$t('news_admin.categories_box.new_name')"
                />
                <label for="news-new-category-parent" class="sr-only">{{
                    $t('news_admin.categories_box.parent')
                }}</label>
                <select
                    id="news-new-category-parent"
                    v-model="newParentId"
                    class="h-11 w-full rounded border border-white/30 bg-white px-2 text-base text-gray-900"
                >
                    <option value="">
                        {{ $t('news_admin.categories_box.parent_none') }}
                    </option>
                    <option
                        v-for="category in categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ '— '.repeat(category.depth) + category.name }}
                    </option>
                </select>
                <p v-if="error" class="text-sm text-red-300">{{ error }}</p>
                <button
                    type="submit"
                    class="min-h-10 rounded border border-white/30 px-3 font-semibold hover:bg-white/10 disabled:opacity-50"
                    :disabled="processing || !newName.trim()"
                >
                    {{ $t('news_admin.categories_box.add_button') }}
                </button>
            </form>
        </template>
    </SidebarBox>
</template>
