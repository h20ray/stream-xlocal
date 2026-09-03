<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Mail } from '@lucide/vue';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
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
import ProfileIdentityForm from '@/pages/settings/profile/ProfileIdentityForm.vue';
import type { ProfileIdentityData } from '@/pages/settings/profile/types';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isSuperAdmin = computed(
    () => (page.props.auth.user as { role?: string })?.role === 'super_admin',
);

defineProps<{
    profileIdentity: ProfileIdentityData;
}>();
</script>

<template>
    <Head :title="$t('settings.profile.page_title')" />

    <h1 class="sr-only">{{ $t('settings.profile.page_title') }}</h1>

    <div class="space-y-6">
        <!-- Main Social Profile Identity Form (Avatar, Banner, Name, Handle, Bio, Location, Website, Visibility) -->
        <ProfileIdentityForm :identity="profileIdentity" />

        <!-- Account & Login (Email) -->
        <Card class="border-border bg-card shadow-sm">
            <CardHeader>
                <CardTitle class="text-base font-semibold">
                    {{ $t('settings.profile.account_title') }}
                </CardTitle>
                <CardDescription>
                    {{ $t('settings.profile.account_description') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    :action="ProfileController.update().url"
                    method="patch"
                    class="space-y-4"
                    v-slot="{ errors, processing }"
                >
                    <input type="hidden" name="name" :value="user.name" />

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="email" class="text-sm font-medium">
                                {{ $t('settings.profile.email_label') }}
                            </Label>
                            <Badge
                                v-if="user.email_verified_at"
                                variant="secondary"
                                class="gap-1 text-xs font-normal text-green-600 dark:text-green-400"
                            >
                                <CheckCircle2 class="size-3" />
                                <span>{{
                                    $t('settings.profile.verified')
                                }}</span>
                            </Badge>
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <div class="relative flex-1">
                                <Mail
                                    class="absolute top-2.5 left-3 size-4 text-muted-foreground"
                                />
                                <Input
                                    id="email"
                                    type="email"
                                    class="pl-9"
                                    name="email"
                                    :default-value="user.email"
                                    required
                                    autocomplete="username"
                                    :placeholder="
                                        $t('settings.profile.email_placeholder')
                                    "
                                />
                            </div>
                            <Button
                                :disabled="processing"
                                data-test="update-profile-button"
                                class="shrink-0"
                            >
                                {{ $t('common.actions.save') }}
                            </Button>
                        </div>
                        <InputError :message="errors.email" />
                    </div>

                    <!-- Email Verification Notice -->
                    <div
                        v-if="
                            page.props.mustVerifyEmail &&
                            !user.email_verified_at
                        "
                        class="rounded-lg border border-amber-500/20 bg-amber-500/10 p-3 text-sm"
                    >
                        <p class="text-amber-800 dark:text-amber-300">
                            {{ $t('settings.profile.unverified') }}
                            <Link
                                :href="send()"
                                as="button"
                                class="ml-1 font-medium underline underline-offset-4 hover:opacity-80"
                            >
                                {{ $t('settings.profile.resend_verification') }}
                            </Link>
                        </p>

                        <div
                            v-if="
                                page.props.status === 'verification-link-sent'
                            "
                            class="mt-2 text-xs font-medium text-green-600 dark:text-green-400"
                        >
                            {{ $t('settings.profile.verification_sent') }}
                        </div>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <!-- Danger Zone: Delete Account -->
        <DeleteUser v-if="!isSuperAdmin" />
    </div>
</template>
