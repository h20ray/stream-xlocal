<script setup lang="ts">
import { RefreshCw, Search, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface Props {
    searchQuery: string;
    loading: boolean;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    (e: 'update:searchQuery', value: string): void;
    (e: 'refresh'): void;
}>();
</script>

<template>
    <div class="flex items-center gap-2">
        <div class="relative flex-1">
            <Search
                class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
            />
            <Input
                :model-value="props.searchQuery"
                type="text"
                :placeholder="$t('radio.stations.search_songs')"
                class="pr-8 pl-9"
                @input="
                    emit(
                        'update:searchQuery',
                        ($event.target as HTMLInputElement).value,
                    )
                "
            />
            <button
                v-if="props.searchQuery"
                class="absolute top-2.5 right-2.5 text-muted-foreground hover:text-foreground"
                :aria-label="$t('radio.stations.clear_search')"
                @click="emit('update:searchQuery', '')"
            >
                <X class="size-4" />
            </button>
        </div>
        <Button
            variant="outline"
            size="icon"
            :disabled="props.loading"
            :aria-label="$t('radio.stations.refresh')"
            @click="emit('refresh')"
        >
            <RefreshCw
                class="size-4"
                :class="{ 'animate-spin': props.loading }"
            />
        </Button>
    </div>
</template>
