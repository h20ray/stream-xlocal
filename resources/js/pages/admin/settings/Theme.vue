<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { useTheme } from '@/composables/useTheme';
import type { ThemeColor, BaseColor, RadiusSize } from '@/lib/themes-data';
import { update as updateThemeRoute } from '@/routes/admin/settings/theme';

interface Props {
    themeSettings: {
        theme: string;
        base_color: string;
        radius: string;
    };
}

const props = defineProps<Props>();
const { t } = useI18n();

// Initialize the reactive client-side composable
const { theme, baseColor, radius } = useTheme();

// Create the Inertia form
const form = useForm({
    theme: props.themeSettings.theme as ThemeColor,
    base_color: props.themeSettings.base_color as BaseColor,
    radius: props.themeSettings.radius as RadiusSize,
});

// Update the composable state when form settings change to trigger live preview
watch(
    () => form.theme,
    (newVal) => (theme.value = newVal),
);
watch(
    () => form.base_color,
    (newVal) => (baseColor.value = newVal),
);
watch(
    () => form.radius,
    (newVal) => (radius.value = newVal),
);

const baseColors = [
    {
        name: 'xlocal' as const,
        label: 'xLocal',
        lightBg: '#e2e8f0',
        darkBg: '#0f172a',
        border: '#cbd5e1',
    },
    {
        name: 'zinc' as const,
        label: 'Zinc',
        lightBg: '#e4e4e7',
        darkBg: '#18181b',
        border: '#d4d4d8',
    },
    {
        name: 'slate' as const,
        label: 'Slate',
        lightBg: '#e2e8f0',
        darkBg: '#0f172a',
        border: '#cbd5e1',
    },
    {
        name: 'stone' as const,
        label: 'Stone',
        lightBg: '#e7e5e4',
        darkBg: '#1c1917',
        border: '#d6d3d1',
    },
    {
        name: 'gray' as const,
        label: 'Gray',
        lightBg: '#e5e7eb',
        darkBg: '#111827',
        border: '#d1d5db',
    },
    {
        name: 'neutral' as const,
        label: 'Neutral',
        lightBg: '#e5e5e5',
        darkBg: '#171717',
        border: '#d4d4d8',
    },
];

const accentColors = [
    { name: 'xlocal' as const, color: '#18181b' },
    { name: 'zinc' as const, color: '#18181b' },
    { name: 'slate' as const, color: '#0f172a' },
    { name: 'stone' as const, color: '#1c1917' },
    { name: 'gray' as const, color: '#111827' },
    { name: 'neutral' as const, color: '#171717' },
    { name: 'red' as const, color: '#ef4444' },
    { name: 'rose' as const, color: '#f43f5e' },
    { name: 'orange' as const, color: '#f97316' },
    { name: 'green' as const, color: '#22c55e' },
    { name: 'blue' as const, color: '#3b82f6' },
    { name: 'yellow' as const, color: '#eab308' },
    { name: 'violet' as const, color: '#8b5cf6' },
];

const radiusOptions = [
    { value: '0' as const, label: '0' },
    { value: '0.3' as const, label: '0.3' },
    { value: '0.5' as const, label: '0.5' },
    { value: '0.75' as const, label: '0.75' },
    { value: '1.0' as const, label: '1.0' },
];

function submit() {
    form.post(updateThemeRoute.url(), {
        preserveState: true,
        preserveScroll: true,
    });
}

function resetToDefault() {
    form.theme = 'xlocal';
    form.base_color = 'xlocal';
    form.radius = '0.5';
}
</script>

<template>
    <Head :title="t('settings.theme.title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between border-b pb-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ t('settings.theme.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ t('settings.theme.description') }}
                </p>
            </div>
            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    @click="resetToDefault"
                    :disabled="form.processing"
                    class="shadow-sm"
                >
                    {{ t('settings.general.restore_default') }}
                </Button>
                <Button
                    :disabled="form.processing"
                    @click="submit"
                    class="shadow-sm"
                >
                    {{
                        form.processing
                            ? $t('common.states.saving')
                            : $t('common.actions.save')
                    }}
                </Button>
            </div>
        </div>

        <div class="grid gap-8 lg:grid-cols-12">
            <!-- Left Side: Controls inside Cards -->
            <div class="space-y-6 lg:col-span-7">
                <form @submit.prevent="submit" class="space-y-6">
                    <Card class="border-border bg-card shadow-sm">
                        <CardHeader class="border-b">
                            <CardTitle class="text-lg font-semibold">{{
                                t('settings.theme.base_color')
                            }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-3 gap-3 sm:grid-cols-6">
                                <button
                                    v-for="color in baseColors"
                                    :key="color.name"
                                    type="button"
                                    @click="form.base_color = color.name"
                                    :class="[
                                        'flex flex-col items-center justify-between gap-2 rounded-lg border-2 p-3 text-left transition-all hover:bg-neutral-50 dark:hover:bg-neutral-900',
                                        form.base_color === color.name
                                            ? 'border-primary ring-2 ring-primary/20'
                                            : 'border-muted',
                                    ]"
                                >
                                    <span
                                        class="flex h-6 w-full overflow-hidden rounded-md border"
                                        :style="{
                                            borderColor: color.border,
                                        }"
                                    >
                                        <span
                                            class="h-full w-1/2"
                                            :style="{
                                                backgroundColor: color.lightBg,
                                            }"
                                        ></span>
                                        <span
                                            class="h-full w-1/2"
                                            :style="{
                                                backgroundColor: color.darkBg,
                                            }"
                                        ></span>
                                    </span>
                                    <span class="text-xs font-medium">{{
                                        t(
                                            `settings.theme.presets.${color.name}`,
                                        )
                                    }}</span>
                                </button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card class="border-border bg-card shadow-sm">
                        <CardHeader class="border-b">
                            <CardTitle class="text-lg font-semibold">{{
                                t('settings.theme.accent_color')
                            }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="flex flex-wrap gap-2.5">
                                <button
                                    v-for="color in accentColors"
                                    :key="color.name"
                                    type="button"
                                    @click="form.theme = color.name"
                                    :class="[
                                        'group relative flex h-9 items-center gap-2 rounded-md border px-3 text-sm font-medium transition-all hover:bg-neutral-50 dark:hover:bg-neutral-900',
                                        form.theme === color.name
                                            ? 'border-primary bg-neutral-50 ring-2 ring-primary/20 dark:bg-neutral-900'
                                            : 'border-muted',
                                    ]"
                                >
                                    <span
                                        class="h-4 w-4 rounded-full border border-black/10"
                                        :style="{
                                            backgroundColor: color.color,
                                        }"
                                    ></span>
                                    <span class="text-xs capitalize">{{
                                        t(
                                            `settings.theme.presets.${color.name}`,
                                        )
                                    }}</span>
                                </button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card class="border-border bg-card shadow-sm">
                        <CardHeader class="border-b">
                            <CardTitle class="text-lg font-semibold">{{
                                t('settings.theme.radius')
                            }}</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="flex gap-2">
                                <button
                                    v-for="rad in radiusOptions"
                                    :key="rad.value"
                                    type="button"
                                    @click="form.radius = rad.value"
                                    :class="[
                                        'flex h-9 w-12 items-center justify-center rounded-md border text-sm font-medium transition-all hover:bg-neutral-50 dark:hover:bg-neutral-900',
                                        form.radius === rad.value
                                            ? 'border-primary bg-neutral-50 ring-2 ring-primary/20 dark:bg-neutral-900'
                                            : 'border-muted',
                                    ]"
                                >
                                    {{ rad.label }}
                                </button>
                            </div>
                        </CardContent>
                    </Card>
                </form>
            </div>

            <!-- Right Side: Real-time Visual Preview Card -->
            <div class="h-fit space-y-4 lg:sticky lg:top-6 lg:col-span-5">
                <Label class="text-base font-semibold text-muted-foreground">{{
                    t('settings.theme.preview')
                }}</Label>

                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg">{{
                            t('settings.theme.preview_card')
                        }}</CardTitle>
                        <CardDescription
                            >Visual preview of component rendering with your
                            custom configurations.</CardDescription
                        >
                    </CardHeader>
                    <CardContent class="space-y-6 p-6">
                        <!-- Typography & Buttons -->
                        <div class="space-y-2.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >Buttons & Radii</Label
                            >
                            <div class="flex flex-wrap gap-2">
                                <Button size="sm">Primary Action</Button>
                                <Button size="sm" variant="secondary"
                                    >Secondary Action</Button
                                >
                                <Button size="sm" variant="outline"
                                    >Outline Action</Button
                                >
                            </div>
                        </div>

                        <!-- Badge States -->
                        <div class="space-y-2.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >Badges</Label
                            >
                            <div class="flex gap-2">
                                <Badge>Active Badge</Badge>
                                <Badge variant="secondary"
                                    >Secondary Badge</Badge
                                >
                                <Badge variant="destructive"
                                    >Destructive Badge</Badge
                                >
                            </div>
                        </div>

                        <!-- Form Field Rendering -->
                        <div class="space-y-3">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >Form Inputs</Label
                            >
                            <div class="grid gap-2">
                                <Input
                                    type="text"
                                    placeholder="Sample input placeholder..."
                                />
                            </div>
                            <div class="flex items-center space-x-2">
                                <Checkbox id="terms-preview" checked />
                                <label
                                    for="terms-preview"
                                    class="text-sm leading-none font-medium peer-disabled:cursor-not-allowed peer-disabled:opacity-70"
                                >
                                    Checkable checkbox element
                                </label>
                            </div>
                        </div>

                        <!-- Skeleton Preview -->
                        <div class="space-y-2.5">
                            <Label
                                class="text-xs font-semibold text-muted-foreground"
                                >Skeleton & Loading States</Label
                            >
                            <div class="flex items-center space-x-4">
                                <Skeleton class="h-12 w-12 rounded-full" />
                                <div class="flex-1 space-y-2">
                                    <Skeleton class="h-4 w-full" />
                                    <Skeleton class="h-4 w-4/6" />
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
