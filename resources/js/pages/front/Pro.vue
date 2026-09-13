<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3';
import { Check, Crown, Send, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { store as storeProRequest } from '@/actions/App/Http/Controllers/ProController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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

const { t } = useI18n();

const freeFeatures = computed(() => [
    t('front.pro.feature_streaming'),
    t('front.pro.feature_directory'),
    t('front.pro.feature_rewards'),
    t('front.pro.feature_mobile'),
]);

const proFeatures = computed(() => [
    t('front.pro.feature_promotion'),
    t('front.pro.feature_alias'),
    t('front.pro.feature_analytics'),
    t('front.pro.feature_badge'),
    t('front.pro.feature_support'),
]);

const form = useForm<{
    name: string;
    email: string;
    station_name: string;
    message: string;
}>({
    name: '',
    email: '',
    station_name: '',
    message: '',
});

const submit = () => {
    form.post(storeProRequest.url(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="t('front.pro.title')">
        <meta name="description" :content="t('front.meta.pro_description')" />
    </Head>

    <div class="mx-auto max-w-5xl space-y-10">
        <!-- Hero -->
        <div class="mx-auto max-w-2xl space-y-3 text-center">
            <Badge variant="secondary" class="gap-1">
                <Sparkles class="size-3" />
                {{ t('front.pro.badge') }}
            </Badge>
            <h1
                class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl"
            >
                {{ t('front.pro.title') }}
            </h1>
            <p class="text-base text-muted-foreground">
                {{ t('front.pro.subtitle') }}
            </p>
        </div>

        <!-- Plans -->
        <div class="grid gap-6 md:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="text-lg">{{
                        t('front.pro.free_plan')
                    }}</CardTitle>
                    <CardDescription>{{
                        t('front.pro.free_desc')
                    }}</CardDescription>
                    <p class="pt-2 text-3xl font-bold text-foreground">
                        {{ t('front.pro.free_price') }}
                    </p>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3 text-sm text-muted-foreground">
                        <li
                            v-for="feature in freeFeatures"
                            :key="feature"
                            class="flex items-start gap-2"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            />
                            {{ feature }}
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card class="relative border-primary/40 shadow-lg shadow-primary/5">
                <Badge class="absolute -top-2.5 right-4">
                    <Crown class="size-3" />
                    {{ t('front.pro.recommended') }}
                </Badge>
                <CardHeader>
                    <CardTitle class="text-lg text-primary">
                        {{ t('front.pro.pro_plan') }}
                    </CardTitle>
                    <CardDescription>{{
                        t('front.pro.pro_desc')
                    }}</CardDescription>
                    <p class="pt-2 text-3xl font-bold text-foreground">
                        {{ t('front.pro.pro_price') }}
                        <span class="text-sm font-normal text-muted-foreground">
                            {{ t('front.pro.pro_price_period') }}
                        </span>
                    </p>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3 text-sm text-foreground">
                        <li
                            v-for="feature in proFeatures"
                            :key="feature"
                            class="flex items-start gap-2"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            {{ feature }}
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <!-- Request form -->
        <Card>
            <CardHeader>
                <CardTitle class="text-xl font-bold">
                    {{ t('front.pro.form_title') }}
                </CardTitle>
                <CardDescription>{{
                    t('front.pro.form_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="pro-name">{{
                                t('front.contact.name')
                            }}</Label>
                            <Input
                                id="pro-name"
                                v-model="form.name"
                                type="text"
                                required
                                autocomplete="name"
                                :placeholder="
                                    t('front.contact.name_placeholder')
                                "
                            />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="pro-email">{{
                                t('front.contact.email')
                            }}</Label>
                            <Input
                                id="pro-email"
                                v-model="form.email"
                                type="email"
                                required
                                autocomplete="email"
                                :placeholder="
                                    t('front.contact.email_placeholder')
                                "
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="pro-station">{{
                            t('front.pro.station_name')
                        }}</Label>
                        <Input
                            id="pro-station"
                            v-model="form.station_name"
                            type="text"
                            required
                            :placeholder="
                                t('front.pro.station_name_placeholder')
                            "
                        />
                        <InputError :message="form.errors.station_name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="pro-message">{{
                            t('front.pro.message')
                        }}</Label>
                        <textarea
                            id="pro-message"
                            v-model="form.message"
                            rows="4"
                            data-slot="textarea"
                            :placeholder="t('front.pro.message_placeholder')"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 md:text-sm"
                        />
                        <InputError :message="form.errors.message" />
                    </div>

                    <Button
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="form.processing"
                    >
                        <Send class="size-4" />
                        {{ t('front.pro.submit') }}
                    </Button>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
