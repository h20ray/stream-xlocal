<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
import { watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

const { t } = useI18n();

watchEffect(() => {
    setLayoutProps({
        title: t('auth.force_password_change.title'),
        description: t('auth.force_password_change.description'),
    });
});

const form = useForm({
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/force-password-change', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('auth.force_password_change.head_title')" />

    <div class="flex flex-col items-center gap-4">
        <div
            class="flex size-12 items-center justify-center rounded-full border bg-muted"
        >
            <ShieldAlert class="size-6 text-muted-foreground" />
        </div>

        <div class="text-center">
            <p class="text-sm text-muted-foreground">
                {{ $t('auth.force_password_change.notice') }}
            </p>
        </div>
    </div>

    <form @submit.prevent="submit" class="flex flex-col gap-6">
        <div class="grid gap-2">
            <Label for="password">{{
                $t('auth.force_password_change.new_label')
            }}</Label>
            <input
                id="password"
                v-model="form.password"
                type="password"
                class="flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                required
                autocomplete="new-password"
                :placeholder="$t('auth.force_password_change.new_placeholder')"
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">{{
                $t('auth.force_password_change.confirm_label')
            }}</Label>
            <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                class="flex h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                required
                autocomplete="new-password"
                :placeholder="
                    $t('auth.force_password_change.confirm_placeholder')
                "
            />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            {{ $t('auth.force_password_change.submit') }}
        </Button>
    </form>
</template>
