<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { update } from '@/routes/admin/settings/general';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface Setting {
    site_title: string;
    tagline: string;
    site_icon: string | null;
    new_user_default_role: string;
    site_language: string;
    timezone: string;
    date_format: string;
    week_starts_on: string;
}

interface Props {
    settings: Setting;
    supportedLocales: Record<string, string>;
    timezones: Array<{ value: string; label: string }>;
    roles: Array<{ name: string; value: string }>;
}

const props = defineProps<Props>();

const form = useForm({
    site_title: props.settings.site_title,
    tagline: props.settings.tagline,
    site_icon: null as File | null,
    new_user_default_role: props.settings.new_user_default_role,
    site_language: props.settings.site_language,
    timezone: props.settings.timezone,
    date_format: props.settings.date_format,
    week_starts_on: props.settings.week_starts_on,
});

const dateFormats = [
    { value: 'H:i', label: 'H:i (24-hour)' },
    { value: 'h:i A', label: 'h:i A (12-hour)' },
    { value: 'H:i:s', label: 'H:i:s (24-hour with seconds)' },
    { value: 'd/m/Y', label: 'd/m/Y' },
    { value: 'm/d/Y', label: 'm/d/Y' },
    { value: 'Y-m-d', label: 'Y-m-d (ISO)' },
    { value: 'd F Y', label: 'd F Y (1 January 2026)' },
    { value: 'F j, Y', label: 'F j, Y (January 1, 2026)' },
];

const weekStartsOptions = [
    { value: 'Monday', label: 'Monday' },
    { value: 'Sunday', label: 'Sunday' },
    { value: 'Saturday', label: 'Saturday' },
];

function submit() {
    form.post(update().url, {
        preserveScroll: true,
    });
}

function handleIconChange(e: Event) {
    const target = e.target as HTMLInputElement;
    if (target.files?.[0]) {
        form.site_icon = target.files[0];
    }
}
</script>

<template>
    <Head title="General Settings" />

    <div class="px-4 py-6">
        <Heading
            title="General Settings"
            description="Manage site-wide general configuration"
        />

        <div class="mt-6 max-w-2xl">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Site Title -->
                <div class="grid gap-2">
                    <Label for="site_title">Site Title</Label>
                    <Input
                        id="site_title"
                        v-model="form.site_title"
                        placeholder="My Application"
                    />
                    <InputError :message="form.errors.site_title" />
                </div>

                <!-- Tagline -->
                <div class="grid gap-2">
                    <Label for="tagline">Tagline</Label>
                    <Input
                        id="tagline"
                        v-model="form.tagline"
                        placeholder="A short description of your site"
                    />
                    <InputError :message="form.errors.tagline" />
                </div>

                <!-- Site Icon -->
                <div class="grid gap-2">
                    <Label for="site_icon">Site Icon (favicon)</Label>
                    <div v-if="props.settings.site_icon" class="text-sm text-muted-foreground">
                        Current:
                        <img
                            :src="props.settings.site_icon"
                            alt="Site icon"
                            class="inline-block h-4 w-4"
                        />
                    </div>
                    <Input
                        id="site_icon"
                        type="file"
                        accept="image/*"
                        @change="handleIconChange"
                    />
                    <InputError :message="form.errors.site_icon" />
                </div>

                <!-- New User Default Role -->
                <div class="grid gap-2">
                    <Label>New User Default Role</Label>
                    <Select
                        :default-value="form.new_user_default_role"
                        @update:model-value="form.new_user_default_role = $event"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select role" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="role in props.roles"
                                :key="role.value"
                                :value="role.value"
                            >
                                {{ role.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.new_user_default_role" />
                </div>

                <!-- Site Language -->
                <div class="grid gap-2">
                    <Label>Site Language</Label>
                    <Select
                        :default-value="form.site_language"
                        @update:model-value="form.site_language = $event"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select language" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="(label, value) in props.supportedLocales"
                                :key="value"
                                :value="value"
                            >
                                {{ label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.site_language" />
                </div>

                <!-- Timezone -->
                <div class="grid gap-2">
                    <Label>Timezone</Label>
                    <Select
                        :default-value="form.timezone"
                        @update:model-value="form.timezone = $event"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select timezone" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="tz in props.timezones"
                                :key="tz.value"
                                :value="tz.value"
                            >
                                {{ tz.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.timezone" />
                </div>

                <!-- Date Format -->
                <div class="grid gap-2">
                    <Label>Date Format</Label>
                    <Select
                        :default-value="form.date_format"
                        @update:model-value="form.date_format = $event"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select format" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="df in dateFormats"
                                :key="df.value"
                                :value="df.value"
                            >
                                {{ df.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.date_format" />
                </div>

                <!-- Week Starts On -->
                <div class="grid gap-2">
                    <Label>Week Starts On</Label>
                    <Select
                        :default-value="form.week_starts_on"
                        @update:model-value="form.week_starts_on = $event"
                    >
                        <SelectTrigger class="w-full">
                            <SelectValue placeholder="Select day" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="day in weekStartsOptions"
                                :key="day.value"
                                :value="day.value"
                            >
                                {{ day.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.week_starts_on" />
                </div>

                <div class="flex items-center gap-4">
                    <Button :disabled="form.processing">
                        {{ form.processing ? 'Saving...' : 'Save' }}
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>
