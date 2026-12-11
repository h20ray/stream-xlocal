<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { MediaItem } from './useMediaLibrary';

defineProps<{
    items: MediaItem[];
    selectedId: number | null;
    isLoading: boolean;
    hasMore: boolean;
}>();

const emit = defineEmits<{
    select: [item: MediaItem];
    loadMore: [];
}>();
</script>

<template>
    <div class="space-y-4">
        <p
            v-if="!items.length && !isLoading"
            class="rounded border border-gray-200 bg-gray-50 p-6 text-center text-base text-gray-700"
        >
            {{ $t('news_admin.media.empty') }}
        </p>
        <ul
            v-else
            class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5"
            role="listbox"
            :aria-label="$t('news_admin.media.title')"
        >
            <li v-for="item in items" :key="item.id">
                <button
                    type="button"
                    role="option"
                    :aria-selected="selectedId === item.id"
                    class="relative block aspect-square w-full overflow-hidden rounded border-2 bg-gray-100 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    :class="
                        selectedId === item.id
                            ? 'border-blue-600'
                            : 'border-transparent hover:border-gray-400'
                    "
                    @click="emit('select', item)"
                >
                    <img
                        :src="item.url"
                        :alt="item.alt ?? item.name ?? ''"
                        loading="lazy"
                        class="size-full object-cover"
                    />
                    <span
                        v-if="selectedId === item.id"
                        class="absolute top-1 right-1 flex size-6 items-center justify-center rounded bg-blue-600 text-white"
                    >
                        <Check class="size-4" />
                    </span>
                </button>
            </li>
        </ul>
        <div class="text-center">
            <p v-if="isLoading" class="text-sm text-gray-600">
                {{ $t('news_admin.common.loading') }}
            </p>
            <button
                v-else-if="hasMore"
                type="button"
                class="min-h-10 rounded border border-gray-400 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-100"
                @click="emit('loadMore')"
            >
                {{ $t('news_admin.media.load_more') }}
            </button>
        </div>
    </div>
</template>
