<script setup lang="ts">
import SidebarBox from './SidebarBox.vue';

const excerpt = defineModel<string>({ required: true });
</script>

<template>
    <SidebarBox
        :title="$t('news_admin.excerpt_box.title')"
        :default-open="false"
    >
        <label for="news-excerpt" class="sr-only">{{
            $t('news_admin.excerpt_box.title')
        }}</label>
        <textarea
            id="news-excerpt"
            v-model="excerpt"
            rows="4"
            maxlength="1000"
            class="w-full rounded border border-white/30 bg-white p-3 text-base text-gray-900"
        />
        <p class="text-sm text-white/60">
            {{ $t('news_admin.excerpt_box.hint') }}
        </p>
    </SidebarBox>
</template>
