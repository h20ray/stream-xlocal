<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import ImageCropper from '@/components/ImageCropper.vue';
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
import { update } from '@/routes/admin/settings/general';

interface Setting {
    site_title: string;
    tagline: string;
    site_icon: string | null;
    new_user_default_role: string;
    site_language: string;
    timezone: string;
    date_format: string;
    time_format: string;
    week_starts_on: string;
    analytics_provider: string;
    analytics_domain: string;
    analytics_id: string;
}

interface Props {
    settings: Setting;
    supportedLocales: Record<string, string>;
    timezones: Array<{ value: string; label: string }>;
    roles: Array<{ name: string; value: string }>;
}

const props = defineProps<Props>();
const { t } = useI18n();

const form = useForm({
    site_title: props.settings.site_title,
    tagline: props.settings.tagline,
    site_icon: null as File | null,
    remove_site_icon: false,
    new_user_default_role: props.settings.new_user_default_role,
    site_language: props.settings.site_language,
    timezone: props.settings.timezone,
    date_format: props.settings.date_format,
    time_format: props.settings.time_format,
    week_starts_on: props.settings.week_starts_on,
    analytics_provider: props.settings.analytics_provider,
    analytics_domain: props.settings.analytics_domain,
    analytics_id: props.settings.analytics_id,
});

const dateFormats = computed(() => [
    { value: 'j F Y', label: t('settings.general.date_formats.j_F_Y') },
    { value: 'F j, Y', label: t('settings.general.date_formats.F_j_Y') },
    { value: 'Y-m-d', label: t('settings.general.date_formats.Y_m_d') },
    { value: 'm/d/Y', label: t('settings.general.date_formats.m_d_Y') },
    { value: 'd/m/Y', label: t('settings.general.date_formats.d_m_Y') },
    { value: 'd.m.Y', label: t('settings.general.date_formats.d_m_Y_dot') },
]);

const timeFormats = computed(() => [
    { value: 'H:i', label: t('settings.general.time_formats.H_i') },
    { value: 'g:i A', label: t('settings.general.time_formats.g_i_A') },
    { value: 'g:i a', label: t('settings.general.time_formats.g_i_a') },
    { value: 'h:i A', label: t('settings.general.time_formats.h_i_A') },
]);

const weekStartsOptions = computed(() => [
    { value: 'Monday', label: t('settings.general.days.monday') },
    { value: 'Sunday', label: t('settings.general.days.sunday') },
    { value: 'Saturday', label: t('settings.general.days.saturday') },
]);

// Site icon crop flow
const selectedImageSrc = ref<string | null>(null);
const showCropper = ref(false);
const croppedPreviewUrl = ref<string | null>(null);

function handleIconChange(e: Event) {
    const target = e.target as HTMLInputElement;

    if (!target.files?.[0]) {
        return;
    }

    const file = target.files[0];

    // Client-side validation
    const validTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    if (!validTypes.includes(file.type)) {
        form.errors.site_icon = t('settings.general.icon_invalid_type');
        target.value = '';

        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        form.errors.site_icon = t('settings.general.icon_too_large');
        target.value = '';

        return;
    }

    // Read file as data URL for cropper
    const reader = new FileReader();
    reader.onload = () => {
        selectedImageSrc.value = reader.result as string;
        showCropper.value = true;
    };
    reader.readAsDataURL(file);

    // Reset input so re-selecting the same file triggers change again
    target.value = '';
}

function handleCropComplete(data: { file: File; dataUrl: string }) {
    form.site_icon = data.file;
    form.remove_site_icon = false;
    croppedPreviewUrl.value = data.dataUrl;
    form.errors.site_icon = '';
}

function submit() {
    form.post(update.url());
}

function removeSiteIcon() {
    form.remove_site_icon = true;
    form.site_icon = null;
    croppedPreviewUrl.value = null;
    form.post(update.url());
}
</script>

<template>
    <Head :title="$t('settings.general.title')" />

    <div class="space-y-6 p-6">
        <AdminPageHeader
            :title="$t('settings.general.title')"
            :description="$t('settings.general.description')"
        >
            <template #actions>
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
            </template>
        </AdminPageHeader>

        <form
            @submit.prevent="submit"
            class="grid grid-cols-1 gap-6 lg:grid-cols-2"
        >
            <!-- Left Column: Site Identity -->
            <div class="space-y-6">
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            $t('settings.general.site_identity')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Site Title -->
                        <div class="grid gap-2">
                            <Label
                                for="site_title"
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.site_title') }}</Label
                            >
                            <Input
                                id="site_title"
                                v-model="form.site_title"
                                :placeholder="
                                    $t(
                                        'settings.general.site_title_placeholder',
                                    )
                                "
                            />
                            <InputError :message="form.errors.site_title" />
                        </div>

                        <!-- Tagline -->
                        <div class="grid gap-2">
                            <Label
                                for="tagline"
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.tagline') }}</Label
                            >
                            <Input
                                id="tagline"
                                v-model="form.tagline"
                                :placeholder="
                                    $t('settings.general.tagline_placeholder')
                                "
                            />
                            <InputError :message="form.errors.tagline" />
                        </div>

                        <!-- Site Icon -->
                        <div class="grid gap-2">
                            <Label
                                for="site_icon"
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.site_icon') }}</Label
                            >

                            <!-- Preview of newly cropped icon -->
                            <div
                                v-if="croppedPreviewUrl"
                                class="flex items-center gap-3"
                            >
                                <img
                                    :src="croppedPreviewUrl"
                                    :alt="
                                        $t('settings.general.new_icon_preview')
                                    "
                                    class="h-10 w-10 rounded border object-cover"
                                />
                                <span class="text-sm text-muted-foreground">{{
                                    $t('settings.general.new_icon_preview')
                                }}</span>
                            </div>

                            <!-- Current saved icon -->
                            <div
                                v-else-if="props.settings.site_icon"
                                class="flex items-center gap-3"
                            >
                                <img
                                    :src="props.settings.site_icon"
                                    :alt="$t('settings.general.current_icon')"
                                    class="h-10 w-10 rounded border object-cover"
                                />
                                <div class="text-sm">
                                    <span class="text-muted-foreground">{{
                                        $t('settings.general.current_icon')
                                    }}</span>
                                    <span
                                        class="ml-1 text-xs text-muted-foreground/70"
                                        >(favicon.png)</span
                                    >
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="ml-auto"
                                    @click="removeSiteIcon"
                                >
                                    {{ $t('settings.general.restore_default') }}
                                </Button>
                            </div>

                            <Input
                                id="site_icon"
                                type="file"
                                accept="image/png,image/jpeg,image/gif,image/webp"
                                @change="handleIconChange"
                            />
                            <InputError :message="form.errors.site_icon" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right Column: Locale, Timezone, Formats & Access -->
            <div class="space-y-6">
                <!-- Locale & Timezone -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            $t('settings.general.locale_time')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Site Language -->
                        <div class="grid gap-2">
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('settings.general.site_language')
                                }}</Label
                            >
                            <Select
                                v-model="form.site_language"
                                :key="form.site_language"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t(
                                                'settings.general.select_language',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="(
                                            label, value
                                        ) in props.supportedLocales"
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
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.timezone') }}</Label
                            >
                            <Select
                                v-model="form.timezone"
                                :key="form.timezone"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t(
                                                'settings.general.select_timezone',
                                            )
                                        "
                                    />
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

                        <!-- Week Starts On -->
                        <div class="grid gap-2">
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('settings.general.week_starts_on')
                                }}</Label
                            >
                            <Select
                                v-model="form.week_starts_on"
                                :key="form.week_starts_on"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t('settings.general.select_day')
                                        "
                                    />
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
                    </CardContent>
                </Card>

                <!-- Formatting & Defaults -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            $t('settings.general.formatting_defaults')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <!-- Date Format -->
                        <div class="grid gap-2">
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.date_format') }}</Label
                            >
                            <Select
                                v-model="form.date_format"
                                :key="form.date_format"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t('settings.general.select_format')
                                        "
                                    />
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

                        <!-- Time Format -->
                        <div class="grid gap-2">
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('settings.general.time_format') }}</Label
                            >
                            <Select
                                v-model="form.time_format"
                                :key="form.time_format"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t('settings.general.select_format')
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="tf in timeFormats"
                                        :key="tf.value"
                                        :value="tf.value"
                                    >
                                        {{ tf.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.time_format" />
                        </div>

                        <!-- New User Default Role -->
                        <div class="grid gap-2">
                            <Label
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('settings.general.new_user_default_role')
                                }}</Label
                            >
                            <Select
                                v-model="form.new_user_default_role"
                                :key="form.new_user_default_role"
                            >
                                <SelectTrigger class="w-full">
                                    <SelectValue
                                        :placeholder="
                                            $t('settings.general.select_role')
                                        "
                                    />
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
                            <InputError
                                :message="form.errors.new_user_default_role"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Analytics -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            $t('settings.general.analytics.title')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="analytics_provider">{{
                                $t('settings.general.analytics.provider')
                            }}</Label>
                            <Select
                                v-model="form.analytics_provider"
                                :key="form.analytics_provider"
                            >
                                <SelectTrigger
                                    id="analytics_provider"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">{{
                                        $t(
                                            'settings.general.analytics.provider_none',
                                        )
                                    }}</SelectItem>
                                    <SelectItem value="plausible">{{
                                        $t(
                                            'settings.general.analytics.provider_plausible',
                                        )
                                    }}</SelectItem>
                                    <SelectItem value="ga4">{{
                                        $t(
                                            'settings.general.analytics.provider_ga4',
                                        )
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t(
                                        'settings.general.analytics.provider_hint',
                                    )
                                }}
                            </p>
                            <InputError
                                :message="form.errors.analytics_provider"
                            />
                        </div>

                        <div
                            v-if="form.analytics_provider === 'plausible'"
                            class="space-y-2"
                        >
                            <Label for="analytics_domain">{{
                                $t('settings.general.analytics.domain')
                            }}</Label>
                            <Input
                                id="analytics_domain"
                                v-model="form.analytics_domain"
                                type="text"
                                :placeholder="
                                    t(
                                        'settings.general.analytics.domain_placeholder',
                                    )
                                "
                            />
                            <InputError
                                :message="form.errors.analytics_domain"
                            />
                        </div>

                        <div
                            v-if="form.analytics_provider === 'ga4'"
                            class="space-y-2"
                        >
                            <Label for="analytics_id">{{
                                $t('settings.general.analytics.measurement_id')
                            }}</Label>
                            <Input
                                id="analytics_id"
                                v-model="form.analytics_id"
                                type="text"
                                placeholder="G-XXXXXXXXXX"
                            />
                            <InputError :message="form.errors.analytics_id" />
                        </div>
                    </CardContent>
                </Card>
            </div>
        </form>

        <!-- Favicon cropper dialog -->
        <ImageCropper
            v-model:open="showCropper"
            :src="selectedImageSrc"
            :output-size="512"
            @crop="handleCropComplete"
        />
    </div>
</template>
