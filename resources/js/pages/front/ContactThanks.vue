<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const { t } = useI18n();
</script>

<template>
    <Head :title="t('front.contact.thanks_title')" />

    <div class="mx-auto max-w-xl">
        <Card class="border-primary/20">
            <CardContent
                class="flex flex-col items-center gap-4 px-8 py-14 text-center"
            >
                <div
                    class="flex size-14 items-center justify-center rounded-full bg-primary/10 text-primary"
                >
                    <CheckCircle2 class="size-7" />
                </div>

                <h1 class="text-2xl font-bold text-foreground">
                    {{ t('front.contact.thanks_title') }}
                </h1>

                <p
                    class="max-w-sm text-sm leading-relaxed text-muted-foreground"
                >
                    {{ t('front.contact.thanks_body') }}
                </p>

                <Button as-child variant="outline" class="mt-2">
                    <Link href="/">
                        <ArrowLeft class="size-4" />
                        {{ t('front.nav.home') }}
                    </Link>
                </Button>
            </CardContent>
        </Card>
    </div>
</template>
