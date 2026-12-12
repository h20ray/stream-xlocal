<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import SidebarBox from './SidebarBox.vue';

const isFeatured = defineModel<boolean>({ required: true });
</script>

<template>
    <SidebarBox :title="$t('news_admin.featured_flag.title')">
        <div class="flex min-h-10 items-center gap-3">
            <Checkbox
                id="news-is-featured"
                :key="isFeatured ? 'featured' : 'not-featured'"
                class="size-5"
                :model-value="isFeatured"
                @update:model-value="(value) => (isFeatured = value === true)"
            />
            <Label
                for="news-is-featured"
                class="cursor-pointer py-2 text-base font-normal"
            >
                {{ $t('news_admin.featured_flag.label') }}
            </Label>
        </div>
        <p class="text-sm text-muted-foreground">
            {{ $t('news_admin.featured_flag.hint') }}
        </p>
    </SidebarBox>
</template>
