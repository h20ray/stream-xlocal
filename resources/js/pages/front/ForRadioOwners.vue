<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Check,
    Crown,
    FileAudio,
    ListChecks,
    Mail,
    Radio,
    Send,
    ShieldCheck,
    Sparkles,
    Users,
} from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { store as submitStation } from '@/actions/App/Http/Controllers/StationSubmissionController';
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

const props = defineProps<{
    authName?: string | null;
    authEmail?: string | null;
}>();

const { t } = useI18n();

const steps = [
    { icon: ListChecks, key: 'step1' },
    { icon: FileAudio, key: 'step2' },
    { icon: ShieldCheck, key: 'step3' },
    { icon: Users, key: 'step4' },
];

const requirements = ['req_stream', 'req_public', 'req_rights', 'req_account'];

const faqs = ['q1', 'q2', 'q3', 'q4'];

const form = useForm<{
    name: string;
    email: string;
    station_name: string;
    stream_url: string;
    message: string;
}>({
    name: props.authName ?? '',
    email: props.authEmail ?? '',
    station_name: '',
    stream_url: '',
    message: '',
});

const submit = () => {
    form.post(submitStation.url(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="t('front.owners.title')">
        <meta
            name="description"
            :content="t('front.meta.owners_description')"
        />
    </Head>

    <div class="mx-auto max-w-5xl space-y-10">
        <!-- Hero -->
        <div class="mx-auto max-w-2xl space-y-3 text-center">
            <Badge variant="secondary" class="gap-1">
                <Radio class="size-3" />
                {{ t('front.owners.badge') }}
            </Badge>
            <h1
                class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl"
            >
                {{ t('front.owners.title') }}
            </h1>
            <p class="text-base text-muted-foreground">
                {{ t('front.owners.subtitle') }}
            </p>
        </div>

        <!-- How it works -->
        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-foreground">
                {{ t('front.owners.how_title') }}
            </h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card v-for="(step, idx) in steps" :key="step.key">
                    <CardContent class="space-y-2 pt-6">
                        <div
                            class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <component :is="step.icon" class="size-5" />
                        </div>
                        <p
                            class="text-xs font-semibold tracking-wide text-primary uppercase"
                        >
                            {{ t('front.owners.step_label', { n: idx + 1 }) }}
                        </p>
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ t(`front.owners.${step.key}_title`) }}
                        </h3>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ t(`front.owners.${step.key}_desc`) }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </section>

        <!-- Requirements + Pro pitch -->
        <section class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="text-lg">{{
                        t('front.owners.requirements_title')
                    }}</CardTitle>
                    <CardDescription>{{
                        t('front.owners.requirements_desc')
                    }}</CardDescription>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3 text-sm text-muted-foreground">
                        <li
                            v-for="req in requirements"
                            :key="req"
                            class="flex items-start gap-2"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            {{ t(`front.owners.${req}`) }}
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <Card class="border-primary/30 bg-primary/5">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-lg">
                        <Crown class="size-5 text-primary" />
                        {{ t('front.pro.title') }}
                    </CardTitle>
                    <CardDescription>{{
                        t('front.owners.pro_pitch')
                    }}</CardDescription>
                </CardHeader>
                <CardContent>
                    <ul class="mb-4 space-y-2 text-sm text-foreground">
                        <li class="flex items-start gap-2">
                            <BadgeCheck
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            {{ t('front.pro.feature_promotion') }}
                        </li>
                        <li class="flex items-start gap-2">
                            <BadgeCheck
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            {{ t('front.pro.feature_analytics') }}
                        </li>
                        <li class="flex items-start gap-2">
                            <BadgeCheck
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            {{ t('front.pro.feature_badge') }}
                        </li>
                    </ul>
                    <Button as-child variant="outline" class="w-full sm:w-auto">
                        <Link href="/pro">
                            <Sparkles class="size-4" />
                            {{ t('front.owners.learn_pro') }}
                        </Link>
                    </Button>
                </CardContent>
            </Card>
        </section>

        <!-- FAQ -->
        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-foreground">
                {{ t('front.owners.faq_title') }}
            </h2>
            <div class="grid gap-4 md:grid-cols-2">
                <Card v-for="faq in faqs" :key="faq">
                    <CardContent class="space-y-1.5 pt-6">
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ t(`front.owners.${faq}_q`) }}
                        </h3>
                        <p
                            class="text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ t(`front.owners.${faq}_a`) }}
                        </p>
                    </CardContent>
                </Card>
            </div>
        </section>

        <!-- Submission form -->
        <Card id="submit">
            <CardHeader>
                <CardTitle class="text-xl font-bold">
                    {{ t('front.owners.form_title') }}
                </CardTitle>
                <CardDescription>{{
                    t('front.owners.form_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="owner-name">{{
                                t('front.contact.name')
                            }}</Label>
                            <Input
                                id="owner-name"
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
                            <Label for="owner-email">{{
                                t('front.contact.email')
                            }}</Label>
                            <Input
                                id="owner-email"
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
                        <Label for="owner-station">{{
                            t('front.pro.station_name')
                        }}</Label>
                        <Input
                            id="owner-station"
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
                        <Label for="owner-stream">{{
                            t('front.owners.stream_url')
                        }}</Label>
                        <Input
                            id="owner-stream"
                            v-model="form.stream_url"
                            type="url"
                            required
                            placeholder="https://stream.yourradio.id/live"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ t('front.owners.stream_url_hint') }}
                        </p>
                        <InputError :message="form.errors.stream_url" />
                    </div>

                    <div class="space-y-2">
                        <Label for="owner-message">{{
                            t('front.contact.message')
                        }}</Label>
                        <textarea
                            id="owner-message"
                            v-model="form.message"
                            rows="4"
                            data-slot="textarea"
                            :placeholder="t('front.owners.message_placeholder')"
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
                        {{ t('front.owners.submit') }}
                    </Button>
                </form>
            </CardContent>
        </Card>

        <!-- Questions fallback -->
        <div class="text-center">
            <p class="text-sm text-muted-foreground">
                {{ t('front.owners.questions') }}
                <Link
                    href="/contact"
                    class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                >
                    <Mail class="size-3.5" />
                    {{ t('front.nav.contact') }}
                </Link>
            </p>
        </div>
    </div>
</template>
