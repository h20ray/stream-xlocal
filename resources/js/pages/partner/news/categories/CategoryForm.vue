<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as storeCategory } from '@/routes/partner/news/categories';
import type { NewsCategoryNode } from '../types';

const props = defineProps<{
    stationId: number;
    categories: NewsCategoryNode[];
}>();

const form = useForm<{ name: string; parent_id: number | '' }>({
    name: '',
    parent_id: '',
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        parent_id: data.parent_id || null,
    })).post(storeCategory.url(props.stationId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="submit">
        <h3 class="text-lg font-semibold text-white">
            {{ $t('news_admin.categories_page.add_title') }}
        </h3>
        <div class="space-y-1">
            <label
                for="news-category-name"
                class="block font-semibold text-white"
                >{{ $t('news_admin.categories_page.name') }}</label
            >
            <input
                id="news-category-name"
                v-model="form.name"
                type="text"
                maxlength="100"
                required
                class="h-11 w-full rounded border border-white/20 bg-white px-3 text-base text-gray-900"
            />
            <p class="text-sm text-white/60">
                {{ $t('news_admin.categories_page.name_hint') }}
            </p>
            <p v-if="form.errors.name" class="text-sm text-red-300">
                {{ form.errors.name }}
            </p>
        </div>
        <div class="space-y-1">
            <label
                for="news-category-parent"
                class="block font-semibold text-white"
                >{{ $t('news_admin.categories_page.parent') }}</label
            >
            <select
                id="news-category-parent"
                v-model="form.parent_id"
                class="h-11 w-full rounded border border-white/20 bg-white px-2 text-base text-gray-900"
            >
                <option value="">
                    {{ $t('news_admin.categories_page.parent_none') }}
                </option>
                <option
                    v-for="category in categories"
                    :key="category.id"
                    :value="category.id"
                >
                    {{ '— '.repeat(category.depth) + category.name }}
                </option>
            </select>
            <p v-if="form.errors.parent_id" class="text-sm text-red-300">
                {{ form.errors.parent_id }}
            </p>
        </div>
        <button
            type="submit"
            class="min-h-11 rounded-md bg-blue-600 px-5 text-base font-semibold text-white hover:bg-blue-500 disabled:opacity-50"
            :disabled="form.processing"
        >
            {{ $t('news_admin.categories_page.add_button') }}
        </button>
    </form>
</template>
