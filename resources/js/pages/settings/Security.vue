<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { CheckCircle2, ShieldAlert } from '@lucide/vue';
import { computed } from 'vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
    hasPassword?: boolean;
    hasGoogleAccount?: boolean;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = withDefaults(defineProps<Props>(), {
    hasPassword: true,
    hasGoogleAccount: false,
});

const page = usePage();
const user = computed(() => page.props.auth.user);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Security settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="$t('settings.security.page_title')" />

    <h1 class="sr-only">{{ $t('settings.security.page_title') }}</h1>

    <div class="space-y-6">
        <!-- Connected Accounts (e.g. Google OAuth) -->
        <Card
            v-if="props.hasGoogleAccount"
            class="border-border bg-card shadow-sm"
        >
            <CardHeader>
                <CardTitle class="text-base font-semibold">
                    {{ $t('settings.security.connected_accounts_title') }}
                </CardTitle>
                <CardDescription>
                    {{ $t('settings.security.connected_accounts_description') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    class="flex items-center justify-between rounded-xl border border-border bg-muted/20 p-3.5"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-9 items-center justify-center rounded-lg border border-border bg-background shadow-xs"
                        >
                            <svg class="size-4" viewBox="0 0 24 24">
                                <path
                                    fill="#4285F4"
                                    d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                />
                                <path
                                    fill="#34A853"
                                    d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                />
                                <path
                                    fill="#FBBC05"
                                    d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"
                                />
                                <path
                                    fill="#EA4335"
                                    d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"
                                />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-foreground">
                                Google
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ user?.email }}
                            </p>
                        </div>
                    </div>
                    <Badge
                        variant="secondary"
                        class="gap-1 text-xs text-green-600 dark:text-green-400"
                    >
                        <CheckCircle2 class="size-3" />
                        <span>{{ $t('settings.security.connected') }}</span>
                    </Badge>
                </div>
            </CardContent>
        </Card>

        <!-- Password Card: Adaptive for Set Password vs Change Password -->
        <Card class="border-border bg-card shadow-sm">
            <CardHeader>
                <CardTitle class="text-base font-semibold">
                    {{
                        props.hasPassword
                            ? $t('settings.security.change_password_title')
                            : $t('settings.security.set_password_title')
                    }}
                </CardTitle>
                <CardDescription>
                    {{
                        props.hasPassword
                            ? $t(
                                  'settings.security.change_password_description',
                              )
                            : $t('settings.security.set_password_description')
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    :action="SecurityController.update().url"
                    method="put"
                    :options="{
                        preserveScroll: true,
                    }"
                    reset-on-success
                    :reset-on-error="[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]"
                    class="space-y-5"
                    v-slot="{ errors, processing }"
                >
                    <!-- Current Password: only required if the user already has a password -->
                    <div v-if="props.hasPassword" class="grid gap-2">
                        <Label for="current_password">{{
                            $t('settings.security.current_password_label')
                        }}</Label>
                        <PasswordInput
                            id="current_password"
                            name="current_password"
                            class="mt-1 block w-full"
                            autocomplete="current-password"
                            :placeholder="
                                $t(
                                    'settings.security.current_password_placeholder',
                                )
                            "
                        />
                        <InputError :message="errors.current_password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password">{{
                            $t('settings.security.new_password_label')
                        }}</Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            class="mt-1 block w-full"
                            autocomplete="new-password"
                            :placeholder="
                                $t('settings.security.new_password_placeholder')
                            "
                            :passwordrules="props.passwordRules"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation">{{
                            $t('settings.security.confirm_password_label')
                        }}</Label>
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            class="mt-1 block w-full"
                            autocomplete="new-password"
                            :placeholder="
                                $t(
                                    'settings.security.confirm_password_placeholder',
                                )
                            "
                            :passwordrules="props.passwordRules"
                        />
                        <InputError :message="errors.password_confirmation" />
                    </div>

                    <div class="flex items-center gap-4 pt-1">
                        <Button
                            :disabled="processing"
                            data-test="update-password-button"
                        >
                            {{
                                props.hasPassword
                                    ? $t('common.actions.save')
                                    : $t(
                                          'settings.security.set_password_button',
                                      )
                            }}
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <!-- 2FA & Passkeys: Available once a password is set -->
        <template v-if="props.hasPassword">
            <ManageTwoFactor
                :canManageTwoFactor="canManageTwoFactor"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />

            <ManagePasskeys
                :canManagePasskeys="canManagePasskeys"
                :passkeys="passkeys"
            />
        </template>

        <!-- Notice for passwordless accounts -->
        <Card v-else class="border-border bg-muted/20">
            <CardContent class="flex items-start gap-3 p-4">
                <ShieldAlert
                    class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                />
                <div class="space-y-0.5">
                    <p class="text-sm font-semibold text-foreground">
                        {{
                            $t('settings.security.advanced_security_note_title')
                        }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t(
                                'settings.security.advanced_security_note_description',
                            )
                        }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
