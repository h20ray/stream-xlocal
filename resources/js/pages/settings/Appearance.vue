<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const { t } = useI18n();
const role = computed(() => (page.props.auth.user as { role?: string })?.role);

const roleLabel = computed(() => {
    const labels: Record<string, string> = {
        super_admin: t('settings.roles.super_admin'),
        admin: t('settings.roles.admin'),
        editor: t('settings.roles.editor'),
        user: t('settings.roles.user'),
    };

    return labels[role.value ?? ''] ?? role.value;
});
</script>

<template>
    <Head :title="$t('settings.appearance.page_title')" />

    <h1 class="sr-only">{{ $t('settings.appearance.page_title') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="$t('settings.appearance.page_title')"
            :description="$t('settings.appearance.description')"
        />
        <div class="flex items-center gap-2">
            <span class="text-sm text-muted-foreground"
                >{{ $t('settings.role_label') }}:</span
            >
            <Badge variant="secondary">{{ roleLabel }}</Badge>
        </div>
        <AppearanceTabs />
    </div>
</template>
