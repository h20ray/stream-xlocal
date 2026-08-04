<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, RefreshCw, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface Category {
    id: number;
    name: string;
    slug: string;
}

interface Props {
    searchQuery: string;
    selectedCategory: string;
    categories: Category[];
    isRefreshing: boolean;
    createStationUrl: string;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:selectedCategory', val: string): void;
    (e: 'refresh'): void;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-foreground">
                {{ $t('radio.stations.page_title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('radio.stations.page_subtitle') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <Button
                variant="outline"
                size="sm"
                :disabled="props.isRefreshing"
                @click="emit('refresh')"
            >
                <RefreshCw
                    class="mr-2 size-4"
                    :class="{ 'animate-spin': props.isRefreshing }"
                />
                {{ $t('radio.stations.refresh_status') }}
            </Button>
            <Button as-child size="sm">
                <Link :href="props.createStationUrl">
                    <Plus class="mr-2 size-4" />
                    {{ $t('radio.stations.add_station') }}
                </Link>
            </Button>
        </div>
    </div>

    <!-- Search & Filter Controls Bar -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <Search
                class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
            />
            <Input
                :model-value="props.searchQuery"
                type="text"
                :placeholder="$t('radio.stations.search_placeholder')"
                class="pl-9"
                @input="
                    emit(
                        'update:searchQuery',
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
        </div>
        <Select
            :model-value="props.selectedCategory"
            @update:model-value="
                emit('update:selectedCategory', $event as string)
            "
        >
            <SelectTrigger class="w-full sm:w-[200px]">
                <SelectValue
                    :placeholder="$t('radio.stations.filter_category')"
                />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all">
                    {{ $t('radio.stations.all_categories') }}
                </SelectItem>
                <SelectItem
                    v-for="category in props.categories"
                    :key="category.id"
                    :value="category.id.toString()"
                >
                    {{ category.name }}
                </SelectItem>
            </SelectContent>
        </Select>
    </div>
</template>
