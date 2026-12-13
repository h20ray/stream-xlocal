<script setup lang="ts">
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
</script>

<template>
    <AppLayout>
        <slot />
        <ImpersonationBanner />
    </AppLayout>
</template>
