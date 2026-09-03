<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

type Props = {
    badge?: 'day' | 'admin' | 'none';
};

const props = withDefaults(defineProps<Props>(), {
    badge: 'none',
});

const page = usePage();
const { locale } = useI18n();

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

const currentDayName = computed(() => {
    const localeCode = locale.value === 'id' ? 'id-ID' : 'en-US';
    const day = new Intl.DateTimeFormat(localeCode, { weekday: 'long' }).format(
        new Date(),
    );

    return day.charAt(0).toUpperCase() + day.slice(1);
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
        <AppLogoIcon v-else class="size-7 text-foreground" />
    </div>
    <div
        class="ml-1.5 flex flex-1 flex-col justify-center overflow-hidden text-left leading-tight group-data-[collapsible=icon]:hidden"
    >
        <span
            class="truncate text-base font-semibold tracking-tight text-foreground sm:text-lg"
            :class="{ '!text-sm': props.badge !== 'none' }"
        >
            {{ siteTitle }}
        </span>
        <div v-if="props.badge !== 'none'" class="mt-0.5 flex items-center">
            <span
                v-if="props.badge === 'admin'"
                class="inline-flex items-center gap-1 rounded-full border border-emerald-500/25 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-medium text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400"
            >
                <span
                    class="size-1.5 rounded-full bg-emerald-500"
                    aria-hidden="true"
                />
                {{ $t('menu.admin_area') }}
            </span>
            <span
                v-else-if="props.badge === 'day'"
                class="inline-flex items-center rounded-full border border-border/50 bg-muted/70 px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground"
            >
                {{ currentDayName }}
            </span>
        </div>
    </div>
</template>
