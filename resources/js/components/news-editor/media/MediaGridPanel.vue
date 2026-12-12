<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Button } from '@/components/ui/button';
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
            class="rounded-md border bg-muted/50 p-6 text-center text-base text-muted-foreground"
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
                    class="relative block aspect-square w-full overflow-hidden rounded-md border-2 bg-muted outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    :class="
                        selectedId === item.id
                            ? 'border-primary'
                            : 'border-transparent hover:border-muted-foreground/50'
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
                        class="absolute top-1 right-1 flex size-6 items-center justify-center rounded bg-primary text-primary-foreground"
                    >
                        <Check class="size-4" />
                    </span>
                </button>
            </li>
        </ul>
        <div class="text-center">
            <p v-if="isLoading" class="text-sm text-muted-foreground">
                {{ $t('news_admin.common.loading') }}
            </p>
            <Button
                v-else-if="hasMore"
                type="button"
                variant="outline"
                size="xl"
                @click="emit('loadMore')"
            >
                {{ $t('news_admin.media.load_more') }}
            </Button>
        </div>
    </div>
</template>
