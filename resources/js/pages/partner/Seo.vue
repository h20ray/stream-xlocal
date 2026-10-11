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
            <h2 class="text-2xl font-bold tracking-tight text-white">
                {{ t('partner.seo.title') }}
            </h2>
            <p class="text-sm text-white/50">
                {{ t('partner.seo.description') }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="grid gap-6 md:grid-cols-2">
                <!-- Search Engine Meta Card -->
                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md"
                >
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-white">
                            <Search class="size-5 text-purple-400" />
                            {{ t('partner.seo.title') }}
                        </CardTitle>
                        <CardDescription class="text-white/40">
                            {{ t('partner.seo.description') }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Meta Title -->
                        <div class="space-y-2">
                            <Label for="seo_title" class="text-white/80">
                                {{ t('partner.seo.meta_title') }}
                            </Label>
                            <Input
                                id="seo_title"
                                type="text"
                                v-model="form.seo_title"
                                class="border-white/10 bg-white/5 text-white"
                                :placeholder="t('partner.seo.meta_title_hint')"
                            />
                            <InputError :message="form.errors.seo_title" />
                        </div>

                        <!-- Meta Description -->
                        <div class="space-y-2">
                            <Label for="seo_description" class="text-white/80">
                                {{ t('partner.seo.meta_description') }}
                            </Label>
                            <textarea
                                id="seo_description"
                                v-model="form.seo_description"
                                rows="4"
                                class="flex min-h-[80px] w-full rounded-md border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder:text-white/30 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            ></textarea>
                            <InputError
                                :message="form.errors.seo_description"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Custom URL Card -->
                <Card
                    class="border-white/5 bg-white/5 text-white backdrop-blur-md"
                >
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-white">
                            <Link2 class="size-5 text-blue-400" />
                            {{ t('partner.seo.custom_slug') }}
                        </CardTitle>
                        <CardDescription class="text-white/40">
                            {{ t('partner.seo.custom_slug_hint') }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="custom_slug" class="text-white/80">
                                {{ t('partner.seo.custom_slug') }}
                            </Label>
                            <Input
                                id="custom_slug"
                                type="text"
                                v-model="form.custom_slug"
                                class="border-white/10 bg-white/5 text-white"
                            />
                            <InputError :message="form.errors.custom_slug" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end gap-3">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2.5 font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
                >
                    {{ t('partner.seo.save') }}
                </Button>
            </div>
        </form>
    </div>
</template>
