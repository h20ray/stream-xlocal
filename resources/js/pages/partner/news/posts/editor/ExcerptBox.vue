<script setup lang="ts">
import { Label } from '@/components/ui/label';
import SidebarBox from './SidebarBox.vue';

const excerpt = defineModel<string>({ required: true });
</script>

<template>
    <SidebarBox
        :title="$t('news_admin.excerpt_box.title')"
        :default-open="false"
    >
        <Label for="news-excerpt" class="sr-only">{{
            $t('news_admin.excerpt_box.title')
        }}</Label>
        <textarea
            id="news-excerpt"
            v-model="excerpt"
            rows="4"
            maxlength="1000"
            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
        />
        <p class="text-sm text-muted-foreground">
            {{ $t('news_admin.excerpt_box.hint') }}
        </p>
    </SidebarBox>
</template>
