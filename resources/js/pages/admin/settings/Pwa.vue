<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { update as updatePwaRoute } from '@/routes/admin/settings/pwa';

interface PwaSettings {
    pwa_name: string;
    pwa_short_name: string;
    pwa_description: string;
    pwa_theme_color: string;
    pwa_background_color: string;
    pwa_display: string;
    pwa_orientation: string;
}

interface Props {
    settings: PwaSettings;
    displays: Array<{ value: string; label: string }>;
    orientations: Array<{ value: string; label: string }>;
}

const props = defineProps<Props>();

const form = useForm({
    pwa_name: props.settings.pwa_name,
    pwa_short_name: props.settings.pwa_short_name,
    pwa_description: props.settings.pwa_description,
    pwa_theme_color: props.settings.pwa_theme_color,
    pwa_background_color: props.settings.pwa_background_color,
    pwa_display: props.settings.pwa_display,
    pwa_orientation: props.settings.pwa_orientation,
});

function submit() {
    form.post(updatePwaRoute.url());
}
</script>

<template>
    <Head :title="$t('settings.pwa.title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between border-b pb-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('settings.pwa.title') }}
                </h1>
                <p class="text-muted-foreground text-sm">
                    {{ $t('settings.pwa.description') }}
                </p>
            </div>
            <Button :disabled="form.processing" @click="submit" class="shadow-sm">
                {{
                    form.processing
                        ? $t('common.states.saving')
                        : $t('common.actions.save')
                }}
            </Button>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Left Column: App Identity -->
            <div class="space-y-6">
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{ $t('settings.pwa.identity') }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <!-- App Name -->
                        <div class="grid gap-2">
                            <Label for="pwa_name" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_name') }}</Label>
                            <Input
                                id="pwa_name"
                                v-model="form.pwa_name"
                                required
                                placeholder="Stream xLocal"
                            />
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_name_desc') }}</p>
                            <InputError :message="form.errors.pwa_name" />
                        </div>

                        <!-- Short Name -->
                        <div class="grid gap-2">
                            <Label for="pwa_short_name" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_short_name') }}</Label>
                            <Input
                                id="pwa_short_name"
                                v-model="form.pwa_short_name"
                                required
                                placeholder="xLocal"
                            />
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_short_name_desc') }}</p>
                            <InputError :message="form.errors.pwa_short_name" />
                        </div>

                        <!-- App Description -->
                        <div class="grid gap-2">
                            <Label for="pwa_description" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_description') }}</Label>
                            <textarea
                                id="pwa_description"
                                v-model="form.pwa_description"
                                rows="4"
                                class="flex min-h-[100px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                :placeholder="$t('settings.pwa.pwa_description_placeholder')"
                            ></textarea>
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_description_desc') }}</p>
                            <InputError :message="form.errors.pwa_description" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Column: Behavior & Branding -->
            <div class="space-y-6">
                <!-- Behavior & Layout -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{ $t('settings.pwa.behavior') }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <!-- Display Mode -->
                        <div class="grid gap-2">
                            <Label for="pwa_display" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_display') }}</Label>
                            <Select
                                :default-value="form.pwa_display"
                                @update:model-value="form.pwa_display = $event as string"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue :placeholder="$t('settings.general.select_format')" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="mode in props.displays"
                                        :key="mode.value"
                                        :value="mode.value"
                                    >
                                        {{ $t(`settings.pwa.modes.${mode.value}`) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_display_desc') }}</p>
                            <InputError :message="form.errors.pwa_display" />
                        </div>

                        <!-- Orientation -->
                        <div class="grid gap-2">
                            <Label for="pwa_orientation" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_orientation') }}</Label>
                            <Select
                                :default-value="form.pwa_orientation"
                                @update:model-value="form.pwa_orientation = $event as string"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue :placeholder="$t('settings.general.select_format')" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="orientation in props.orientations"
                                        :key="orientation.value"
                                        :value="orientation.value"
                                    >
                                        {{ $t(`settings.pwa.orientations.${orientation.value}`) }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_orientation_desc') }}</p>
                            <InputError :message="form.errors.pwa_orientation" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Branding & Colors -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{ $t('settings.pwa.branding') }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <!-- Theme Color -->
                        <div class="grid gap-2">
                            <Label for="pwa_theme_color" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_theme_color') }}</Label>
                            <div class="flex gap-2">
                                <div class="relative size-10 shrink-0 overflow-hidden rounded-md border border-input shadow-sm">
                                    <input
                                        type="color"
                                        v-model="form.pwa_theme_color"
                                        class="absolute inset-0 size-full cursor-pointer opacity-0"
                                    />
                                    <div
                                        class="size-full"
                                        :style="{ backgroundColor: form.pwa_theme_color }"
                                    />
                                </div>
                                <Input
                                    id="pwa_theme_color"
                                    v-model="form.pwa_theme_color"
                                    class="flex-1 font-mono"
                                    placeholder="#4f46e5"
                                    maxlength="7"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_theme_color_desc') }}</p>
                            <InputError :message="form.errors.pwa_theme_color" />
                        </div>

                        <!-- Background Color -->
                        <div class="grid gap-2">
                            <Label for="pwa_background_color" class="font-medium text-sm text-foreground/90">{{ $t('settings.pwa.pwa_background_color') }}</Label>
                            <div class="flex gap-2">
                                <div class="relative size-10 shrink-0 overflow-hidden rounded-md border border-input shadow-sm">
                                    <input
                                        type="color"
                                        v-model="form.pwa_background_color"
                                        class="absolute inset-0 size-full cursor-pointer opacity-0"
                                    />
                                    <div
                                        class="size-full"
                                        :style="{ backgroundColor: form.pwa_background_color }"
                                    />
                                </div>
                                <Input
                                    id="pwa_background_color"
                                    v-model="form.pwa_background_color"
                                    class="flex-1 font-mono"
                                    placeholder="#0f172a"
                                    maxlength="7"
                                />
                            </div>
                            <p class="text-xs text-muted-foreground/80">{{ $t('settings.pwa.pwa_background_color_desc') }}</p>
                            <InputError :message="form.errors.pwa_background_color" />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </form>
    </div>
</template>
