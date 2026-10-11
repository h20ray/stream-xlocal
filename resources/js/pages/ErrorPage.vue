<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Home, LifeBuoy } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    status: number;
}>();

const { t } = useI18n();

const titleKey = computed(() => `errors.title_${props.status}`);
const descriptionKey = computed(() => `errors.description_${props.status}`);
const hasDescription = computed(
    () => t(descriptionKey.value) !== descriptionKey.value,
);

const handleStatus = computed(() =>
    [403, 404, 500, 503].includes(props.status),
);
</script>

<template>
    <Head :title="handleStatus ? t(titleKey) : t('errors.title_generic')" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-background px-6 py-16 text-center"
    >
        <div class="flex w-full max-w-md flex-col items-center">
            <AppLogoIcon class="size-12 text-muted-foreground/60" />

            <p
                class="mt-8 bg-gradient-to-b from-foreground to-foreground/60 bg-clip-text text-7xl font-bold tracking-tight text-transparent tabular-nums sm:text-8xl"
            >
                {{ status }}
            </p>

            <h1 class="mt-4 text-xl font-semibold text-foreground sm:text-2xl">
                {{ handleStatus ? t(titleKey) : t('errors.title_generic') }}
            </h1>

            <p
                v-if="handleStatus && hasDescription"
                class="mt-2 text-sm leading-relaxed text-muted-foreground"
            >
                {{ t(descriptionKey) }}
            </p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <Button as-child>
                    <Link href="/">
                        <Home class="size-4" />
                        {{ t('errors.back_home') }}
                    </Link>
                </Button>
                <Button as-child variant="outline">
                    <Link href="/contact">
                        <LifeBuoy class="size-4" />
                        {{ t('errors.contact_support') }}
                    </Link>
                </Button>
            </div>
        </div>
    </div>
</template>
