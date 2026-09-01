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
    <div class="flex aspect-square size-8 shrink-0 items-center justify-center">
        <img
            v-if="siteIcon"
            :src="siteIcon"
            :alt="$t('menu.brand_alt')"
            class="size-full rounded-md object-cover"
        />
        <AppLogoIcon v-else class="size-7 text-zinc-900 dark:text-zinc-100" />
    </div>
    <div class="ml-1.5 flex flex-1 items-center overflow-hidden text-left">
        <span
            class="truncate text-base font-bold tracking-tight text-foreground sm:text-lg"
        >
            {{ siteTitle }}
        </span>
    </div>
</template>
