<script setup lang="ts">
import { GitMerge, Lightbulb, Search } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineProps<{
    searchQuery: string;
    showRecommendations: boolean;
    recommendedCount: number;
    selectedCount: number;
    contentType: string;
}>();

const emit = defineEmits<{
    (e: 'update:searchQuery', val: string): void;
    (e: 'update:showRecommendations', val: boolean): void;
    (e: 'openMerge'): void;
    (e: 'search'): void;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <!-- Search bar -->
        <div class="relative flex-1">
            <Search
                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                :model-value="searchQuery"
                :placeholder="$t('common.actions.search')"
                class="pl-9"
                @update:model-value="
                    (v) => emit('update:searchQuery', v as string)
                "
                @keyup.enter="emit('search')"
            />
        </div>

        <!-- Action bar: Recommendations toggle & Merge trigger -->
        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="relative"
                :class="{
                    'border-amber-500/50 bg-amber-500/10 text-amber-600 dark:text-amber-400':
                        showRecommendations,
                }"
                @click="
                    emit('update:showRecommendations', !showRecommendations)
                "
            >
                <Lightbulb class="mr-1.5 size-4 text-amber-500" />
                {{ $t('radio.analytics.smart_suggestions') }}
                <Badge
                    v-if="recommendedCount > 0"
                    variant="secondary"
                    class="ml-1.5 bg-amber-500/20 px-1.5 py-0 text-[10px] text-amber-600 dark:text-amber-400"
                >
                    {{ recommendedCount }}
                </Badge>
            </Button>

            <Button
                v-if="contentType === 'song'"
                type="button"
                variant="outline"
                size="sm"
                :disabled="selectedCount < 2"
                @click="emit('openMerge')"
            >
                <GitMerge class="mr-1.5 size-4 text-primary" />
                {{ $t('radio.analytics.merge_selected') }}
                <Badge
                    v-if="selectedCount > 0"
                    variant="secondary"
                    class="ml-1.5 px-1.5 py-0 text-[10px]"
                >
                    {{ selectedCount }}
                </Badge>
            </Button>
        </div>
    </div>
</template>
