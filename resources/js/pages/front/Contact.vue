<script setup lang="ts">
import { useForm, Head } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { store as storeContact } from '@/actions/App/Http/Controllers/ContactController';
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

const props = defineProps<{
    authName?: string | null;
    authEmail?: string | null;
}>();

const { t } = useI18n();

const form = useForm<{
    name: string;
    email: string;
    message: string;
}>({
    name: props.authName ?? '',
    email: props.authEmail ?? '',
    message: '',
});

const submit = () => {
    form.post(storeContact.url(), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="t('front.nav.contact')">
        <meta
            name="description"
            :content="t('front.meta.contact_description')"
        />
    </Head>

    <div class="mx-auto max-w-2xl space-y-6">
        <Card>
            <CardHeader>
                <CardTitle class="text-2xl font-bold">
                    {{ t('front.contact.title') }}
                </CardTitle>
                <CardDescription>
                    {{ t('front.contact.subtitle') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="contact-name">{{
                                t('front.contact.name')
                            }}</Label>
                            <Input
                                id="contact-name"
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
                            <Label for="contact-email">{{
                                t('front.contact.email')
                            }}</Label>
                            <Input
                                id="contact-email"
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
                        <Label for="contact-message">{{
                            t('front.contact.message')
                        }}</Label>
                        <textarea
                            id="contact-message"
                            v-model="form.message"
                            required
                            rows="6"
                            data-slot="textarea"
                            :placeholder="
                                t('front.contact.message_placeholder')
                            "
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
                        {{ t('front.contact.submit') }}
                    </Button>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
