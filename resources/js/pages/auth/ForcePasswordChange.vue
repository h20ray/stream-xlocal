<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        title: 'Change Your Password',
        description: 'You must change the default password before continuing.',
    },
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
    <Head title="Change Password Required" />

    <div class="flex flex-col items-center gap-4">
        <div
            class="flex size-12 items-center justify-center rounded-full border bg-muted"
        >
            <ShieldAlert class="size-6 text-muted-foreground" />
        </div>

        <div class="text-center">
            <p class="text-sm text-muted-foreground">
                For security purposes, you must change your password before you
                can access the application.
            </p>
        </div>
    </div>

    <form @submit.prevent="submit" class="flex flex-col gap-6">
        <div class="grid gap-2">
            <Label for="password">New Password</Label>
            <input
                id="password"
                v-model="form.password"
                type="password"
                class="border-input file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground flex h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                required
                autocomplete="new-password"
                placeholder="Enter a new password"
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">Confirm Password</Label>
            <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                class="border-input file:text-foreground placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground flex h-9 w-full min-w-0 rounded-md border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm"
                required
                autocomplete="new-password"
                placeholder="Confirm new password"
            />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            Change Password
        </Button>
    </form>
</template>
