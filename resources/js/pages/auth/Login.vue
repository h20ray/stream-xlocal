<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import GoogleSignInButton from '@/components/GoogleSignInButton.vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

const { t } = useI18n();

watchEffect(() => {
    setLayoutProps({
        title: t('auth.login.title'),
        description: t('auth.login.description'),
    });
});

defineProps<{
    status?: string;
    error?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head :title="$t('auth.login.head_title')" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <div
        v-if="error"
        role="alert"
        aria-live="polite"
        class="mb-4 text-center text-sm font-medium text-destructive"
    >
        {{ error }}
    </div>

    <div class="flex flex-col gap-3">
        <GoogleSignInButton :show-divider="false" />
        <PasskeyVerify :show-separator="false" />
    </div>

    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center">
            <Separator class="w-full" />
        </div>
        <div class="relative flex justify-center text-xs uppercase">
            <span class="bg-background px-2 text-muted-foreground">
                {{ $t('auth.or_continue_with') }}
            </span>
        </div>
    </div>

    <Form
        :action="store().url"
        method="post"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{{ $t('auth.login.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    :tabindex="1"
                    autocomplete="email"
                    :placeholder="$t('auth.email_placeholder')"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">{{
                        $t('auth.login.password')
                    }}</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                    >
                        {{ $t('auth.login.forgot') }}
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    :placeholder="$t('auth.login.password_placeholder')"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center space-x-3">
                <Checkbox id="remember" name="remember" :tabindex="3" />
                <Label
                    for="remember"
                    class="cursor-pointer text-sm font-medium"
                >
                    {{ $t('auth.login.remember') }}
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ $t('auth.login.submit') }}
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {{ $t('auth.login.no_account') }}
            <TextLink :href="register()" :tabindex="5">{{
                $t('auth.login.signup')
            }}</TextLink>
        </div>
    </Form>
</template>
