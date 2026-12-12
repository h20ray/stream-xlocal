<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import type { NewsCategoryNode } from '../types';

const props = defineProps<{
    stationId: number;
    categories: NewsCategoryNode[];
}>();

const NO_PARENT = 'none';

const form = useForm<{ name: string; parent_id: number | '' }>({
    name: '',
    parent_id: '',
});

// Reka Select needs string values; keep the form's number | '' shape.
const parentValue = computed<string>({
    get: () => (form.parent_id === '' ? NO_PARENT : String(form.parent_id)),
    set: (value) => {
        form.parent_id = value === NO_PARENT ? '' : Number(value);
    },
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
    <Card class="h-fit">
        <CardHeader>
            <CardTitle class="text-lg">
                {{ $t('news_admin.categories_page.add_title') }}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <form class="space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="news-category-name" class="text-base">{{
                        $t('news_admin.categories_page.name')
                    }}</Label>
                    <Input
                        id="news-category-name"
                        v-model="form.name"
                        type="text"
                        maxlength="100"
                        required
                        class="h-11 md:text-base"
                    />
                    <p class="text-sm text-muted-foreground">
                        {{ $t('news_admin.categories_page.name_hint') }}
                    </p>
                    <p v-if="form.errors.name" class="text-sm text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="news-category-parent" class="text-base">{{
                        $t('news_admin.categories_page.parent')
                    }}</Label>
                    <Select v-model="parentValue">
                        <SelectTrigger
                            id="news-category-parent"
                            class="h-11 w-full md:text-base"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="NO_PARENT" class="text-base">
                                {{
                                    $t('news_admin.categories_page.parent_none')
                                }}
                            </SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                                class="text-base"
                            >
                                {{
                                    '— '.repeat(category.depth) + category.name
                                }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <p
                        v-if="form.errors.parent_id"
                        class="text-sm text-destructive"
                    >
                        {{ form.errors.parent_id }}
                    </p>
                </div>
                <Button type="submit" size="xl" :disabled="form.processing">
                    {{ $t('news_admin.categories_page.add_button') }}
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
