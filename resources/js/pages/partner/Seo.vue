<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Link2, Search } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/partner/seo';

interface StationProps {
    id: number;
    name: string;
    seo_title: string | null;
    seo_description: string | null;
    custom_slug: string | null;
    is_premium: boolean;
}

const props = defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();

const form = useForm({
    seo_title: props.station.seo_title || '',
    seo_description: props.station.seo_description || '',
    custom_slug: props.station.custom_slug || '',
});

function submit() {
    form.post(update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('partner.seo.title')" />

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight">
                {{ t('partner.seo.title') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('partner.seo.description') }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="grid gap-6 md:grid-cols-2">
                <!-- Search Engine Meta Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Search class="size-5 text-primary" />
                            {{ t('partner.seo.title') }}
                        </CardTitle>
                        <CardDescription>
                            {{ t('partner.seo.description') }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Meta Title -->
                        <div class="space-y-2">
                            <Label for="seo_title">
                                {{ t('partner.seo.meta_title') }}
                            </Label>
                            <Input
                                id="seo_title"
                                type="text"
                                v-model="form.seo_title"
                                :placeholder="t('partner.seo.meta_title_hint')"
                            />
                            <InputError :message="form.errors.seo_title" />
                        </div>

                        <!-- Meta Description -->
                        <div class="space-y-2">
                            <Label for="seo_description">
                                {{ t('partner.seo.meta_description') }}
                            </Label>
                            <textarea
                                id="seo_description"
                                v-model="form.seo_description"
                                rows="4"
                                class="min-h-[80px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm dark:bg-input/30"
                            ></textarea>
                            <InputError
                                :message="form.errors.seo_description"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Custom URL Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <Link2 class="size-5 text-primary" />
                            {{ t('partner.seo.custom_slug') }}
                        </CardTitle>
                        <CardDescription>
                            {{ t('partner.seo.custom_slug_hint') }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="custom_slug">
                                {{ t('partner.seo.custom_slug') }}
                            </Label>
                            <Input
                                id="custom_slug"
                                type="text"
                                v-model="form.custom_slug"
                            />
                            <InputError :message="form.errors.custom_slug" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end gap-3">
                <Button type="submit" :disabled="form.processing">
                    {{ t('partner.seo.save') }}
                </Button>
            </div>
        </form>
    </div>
</template>
