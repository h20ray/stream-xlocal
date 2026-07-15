<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();

const siteTitle = computed(() => {
    return (
        (page.props.siteSettings as { site_title?: string })?.site_title ||
        import.meta.env.VITE_APP_NAME ||
        'Stream xLocal'
    );
});

const siteIcon = computed(() => {
    return (page.props.siteSettings as { site_icon?: string | null })
        ?.site_icon;
});
</script>

<template>
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <img
            v-if="siteIcon"
            :src="siteIcon"
            :alt="$t('menu.brand_alt')"
            class="size-full object-cover"
        />
        <AppLogoIcon
            v-else
            class="size-5 fill-current text-white dark:text-black"
        />
    </div>
    <div class="ml-1 grid flex-1 overflow-hidden text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">
            {{ siteTitle }}
        </span>
    </div>
</template>
