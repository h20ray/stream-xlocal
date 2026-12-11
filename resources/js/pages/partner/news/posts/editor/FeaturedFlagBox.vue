<script setup lang="ts">
import SidebarBox from './SidebarBox.vue';

const isFeatured = defineModel<boolean>({ required: true });
</script>

<template>
    <SidebarBox :title="$t('news_admin.featured_flag.title')">
        <label class="flex min-h-10 cursor-pointer items-center gap-3">
            <input
                v-model="isFeatured"
                type="checkbox"
                class="size-5 accent-blue-500"
            />
            <span>{{ $t('news_admin.featured_flag.label') }}</span>
        </label>
        <p class="text-sm text-white/60">
            {{ $t('news_admin.featured_flag.hint') }}
        </p>
    </SidebarBox>
</template>
