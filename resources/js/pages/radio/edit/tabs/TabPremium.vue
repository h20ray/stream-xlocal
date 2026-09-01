<script setup lang="ts">
import { Image as ImageIcon, Info, Trash2, Upload } from '@lucide/vue';
import AndoruTextEffect from '@/components/AndoruTextEffect.vue';
import ColorSafetyBadge from '@/components/ColorSafetyBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { ANDORU_TEXT_EFFECTS } from '@/lib/andoruTextFxCatalog';
import SocialLinksEditor from '@/pages/radio/components/SocialLinksEditor.vue';

defineProps<{
    form: any;
    pwaIconPreview: string | null;
}>();

const emit = defineEmits<{
    fileSelect: [event: Event, field: string];
    removeImage: [field: string];
}>();
</script>

<template>
    <div class="space-y-4">
        <!-- Premium Station -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.premium_station')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.premium_station_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <Label
                            for="is_premium"
                            class="cursor-pointer text-sm font-semibold text-foreground"
                            >{{ $t('radio.stations.premium_station') }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.premium_station_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        id="is_premium"
                        v-model:checked="form.is_premium"
                        :key="form.is_premium ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    v-if="form.is_premium"
                    class="grid grid-cols-1 gap-4 pt-2 sm:grid-cols-2"
                >
                    <div class="space-y-2">
                        <Label for="premium-starts-at">{{
                            $t('radio.stations.premium_starts_at')
                        }}</Label>
                        <DatePicker
                            id="premium-starts-at"
                            v-model="form.premium_starts_at"
                        />
                        <InputError :message="form.errors.premium_starts_at" />
                    </div>
                    <div class="space-y-2">
                        <Label for="premium-ends-at">{{
                            $t('radio.stations.premium_ends_at')
                        }}</Label>
                        <DatePicker
                            id="premium-ends-at"
                            v-model="form.premium_ends_at"
                        />
                        <InputError :message="form.errors.premium_ends_at" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Premium PWA Manifest Settings -->
        <Card v-if="form.is_premium" class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.premium_pwa_title')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.premium_pwa_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <!-- PWA Name -->
                <div class="grid gap-2">
                    <Label
                        for="pwa_name"
                        class="text-sm font-medium text-foreground/90"
                        >{{ $t('radio.stations.premium_pwa_name') }}</Label
                    >
                    <Input
                        id="pwa_name"
                        v-model="form.settings_json.pwa_name"
                        :placeholder="
                            $t('radio.stations.premium_pwa_name_placeholder')
                        "
                    />
                    <p class="text-xs text-muted-foreground/80">
                        {{ $t('radio.stations.premium_pwa_name_desc') }}
                    </p>
                </div>

                <!-- PWA Short Name -->
                <div class="grid gap-2">
                    <Label
                        for="pwa_short_name"
                        class="text-sm font-medium text-foreground/90"
                        >{{
                            $t('radio.stations.premium_pwa_short_name')
                        }}</Label
                    >
                    <Input
                        id="pwa_short_name"
                        v-model="form.settings_json.pwa_short_name"
                        :placeholder="
                            $t(
                                'radio.stations.premium_pwa_short_name_placeholder',
                            )
                        "
                    />
                    <p class="text-xs text-muted-foreground/80">
                        {{ $t('radio.stations.premium_pwa_short_name_desc') }}
                    </p>
                </div>

                <!-- PWA Description -->
                <div class="grid gap-2">
                    <Label
                        for="pwa_description"
                        class="text-sm font-medium text-foreground/90"
                        >{{
                            $t('radio.stations.premium_pwa_description')
                        }}</Label
                    >
                    <textarea
                        id="pwa_description"
                        v-model="form.settings_json.pwa_description"
                        rows="3"
                        class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        :placeholder="
                            $t(
                                'radio.stations.premium_pwa_description_placeholder',
                            )
                        "
                    ></textarea>
                    <p class="text-xs text-muted-foreground/80">
                        {{ $t('radio.stations.premium_pwa_description_desc') }}
                    </p>
                </div>

                <!-- PWA Custom Logo Icon -->
                <div class="space-y-3 border-t border-border pt-4">
                    <div class="flex items-center gap-1.5">
                        <Label
                            for="pwa_icon"
                            class="text-sm font-medium text-foreground/90"
                            >{{ $t('radio.stations.premium_pwa_icon') }}</Label
                        >
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Info
                                    class="size-3.5 cursor-help text-muted-foreground"
                                />
                            </TooltipTrigger>
                            <TooltipContent>
                                {{
                                    $t(
                                        'radio.stations.pwa_icon_transparent_tip',
                                    )
                                }}
                            </TooltipContent>
                        </Tooltip>
                    </div>

                    <div class="flex items-center gap-4">
                        <div
                            class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="
                                    pwaIconPreview ||
                                    form.settings_json.pwa_icon_url
                                "
                                :src="
                                    pwaIconPreview ||
                                    form.settings_json.pwa_icon_url
                                "
                                class="size-full object-cover"
                                alt="PWA Icon Preview"
                            />
                            <ImageIcon
                                v-else
                                class="size-6 text-muted-foreground"
                            />
                        </div>
                        <div class="flex-1 space-y-2">
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="relative cursor-pointer overflow-hidden"
                                >
                                    <Upload class="mr-1 size-3" />
                                    <span>{{
                                        $t('radio.stations.upload_pwa_icon')
                                    }}</span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            emit(
                                                'fileSelect',
                                                $event,
                                                'pwa_icon',
                                            )
                                        "
                                    />
                                </Button>
                                <Button
                                    v-if="
                                        pwaIconPreview ||
                                        form.settings_json.pwa_icon_url
                                    "
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-red-500 hover:text-red-600"
                                    @click="emit('removeImage', 'pwa_icon')"
                                >
                                    <Trash2 class="size-3" />
                                </Button>
                            </div>
                            <Input
                                id="pwa_icon_url"
                                v-model="form.settings_json.pwa_icon_url"
                                :placeholder="
                                    $t('radio.stations.pwa_icon_placeholder')
                                "
                            />
                        </div>
                    </div>
                </div>

                <!-- Station Brand & PWA Colors -->
                <div
                    class="grid grid-cols-1 gap-4 border-t border-border pt-4 md:grid-cols-3"
                >
                    <!-- Station Primary Color -->
                    <div class="grid gap-2">
                        <div class="flex items-center gap-1.5">
                            <Label
                                for="primary_color"
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('radio.stations.primary_color') }}</Label
                            >
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Info
                                        class="size-3.5 cursor-help text-muted-foreground"
                                    />
                                </TooltipTrigger>
                                <TooltipContent>
                                    {{ $t('radio.stations.primary_color_tip') }}
                                </TooltipContent>
                            </Tooltip>
                        </div>
                        <div class="flex gap-2">
                            <div
                                class="relative size-9 shrink-0 overflow-hidden rounded-md border border-input shadow-sm"
                            >
                                <input
                                    type="color"
                                    v-model="form.primary_color"
                                    class="absolute inset-0 size-full cursor-pointer opacity-0"
                                />
                                <div
                                    class="size-full"
                                    :style="{
                                        backgroundColor:
                                            form.primary_color || '#7c3aed',
                                    }"
                                />
                            </div>
                            <Input
                                id="primary_color"
                                v-model="form.primary_color"
                                class="flex-1 font-mono"
                                placeholder="#7c3aed"
                                maxlength="7"
                            />
                        </div>
                        <ColorSafetyBadge :color="form.primary_color" />
                    </div>

                    <!-- Theme Color -->
                    <div class="grid gap-2">
                        <div class="flex items-center gap-1.5">
                            <Label
                                for="pwa_theme_color"
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('radio.stations.pwa_theme_color')
                                }}</Label
                            >
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Info
                                        class="size-3.5 cursor-help text-muted-foreground"
                                    />
                                </TooltipTrigger>
                                <TooltipContent>
                                    {{
                                        $t('radio.stations.pwa_theme_color_tip')
                                    }}
                                </TooltipContent>
                            </Tooltip>
                        </div>
                        <div class="flex gap-2">
                            <div
                                class="relative size-9 shrink-0 overflow-hidden rounded-md border border-input shadow-sm"
                            >
                                <input
                                    type="color"
                                    v-model="form.settings_json.pwa_theme_color"
                                    class="absolute inset-0 size-full cursor-pointer opacity-0"
                                />
                                <div
                                    class="size-full"
                                    :style="{
                                        backgroundColor:
                                            form.settings_json.pwa_theme_color,
                                    }"
                                />
                            </div>
                            <Input
                                id="pwa_theme_color"
                                v-model="form.settings_json.pwa_theme_color"
                                class="flex-1 font-mono"
                                placeholder="#4f46e5"
                                maxlength="7"
                            />
                        </div>
                        <ColorSafetyBadge
                            :color="form.settings_json.pwa_theme_color"
                        />
                    </div>

                    <!-- Background Color -->
                    <div class="grid gap-2">
                        <div class="flex items-center gap-1.5">
                            <Label
                                for="pwa_background_color"
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('radio.stations.pwa_background_color')
                                }}</Label
                            >
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Info
                                        class="size-3.5 cursor-help text-muted-foreground"
                                    />
                                </TooltipTrigger>
                                <TooltipContent>
                                    {{
                                        $t(
                                            'radio.stations.pwa_background_color_tip',
                                        )
                                    }}
                                </TooltipContent>
                            </Tooltip>
                        </div>
                        <div class="flex gap-2">
                            <div
                                class="relative size-9 shrink-0 overflow-hidden rounded-md border border-input shadow-sm"
                            >
                                <input
                                    type="color"
                                    v-model="
                                        form.settings_json.pwa_background_color
                                    "
                                    class="absolute inset-0 size-full cursor-pointer opacity-0"
                                />
                                <div
                                    class="size-full"
                                    :style="{
                                        backgroundColor:
                                            form.settings_json
                                                .pwa_background_color,
                                    }"
                                />
                            </div>
                            <Input
                                id="pwa_background_color"
                                v-model="
                                    form.settings_json.pwa_background_color
                                "
                                class="flex-1 font-mono"
                                placeholder="#0f172a"
                                maxlength="7"
                            />
                        </div>
                        <ColorSafetyBadge
                            :color="form.settings_json.pwa_background_color"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Premium Radio Title Text Effect -->
        <Card v-if="form.is_premium" class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.title_effect_card')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.title_effect_card_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 pt-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <!-- Effect Selection -->
                    <div class="space-y-2">
                        <Label for="title_effect" class="text-sm font-medium">
                            {{ $t('radio.stations.title_effect_select') }}
                        </Label>
                        <select
                            id="title_effect"
                            v-model="form.settings_json.title_effect"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                        >
                            <option value="none">
                                {{ $t('common.none') }}
                            </option>
                            <option
                                v-for="fx in ANDORU_TEXT_EFFECTS"
                                :key="fx.id"
                                :value="fx.id"
                            >
                                {{ fx.name }} ({{ fx.category }})
                            </option>
                        </select>
                    </div>

                    <!-- Trigger Mode -->
                    <div class="space-y-2">
                        <Label
                            for="title_effect_trigger"
                            class="text-sm font-medium"
                        >
                            {{ $t('radio.stations.title_effect_trigger') }}
                        </Label>
                        <select
                            id="title_effect_trigger"
                            v-model="form.settings_json.title_effect_trigger"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                        >
                            <option value="hover">
                                {{ $t('radio.stations.trigger_hover') }}
                            </option>
                            <option value="click">
                                {{ $t('radio.stations.trigger_click') }}
                            </option>
                            <option value="always">
                                {{ $t('radio.stations.trigger_always') }}
                            </option>
                        </select>
                    </div>
                </div>

                <!-- Live Preview Stage -->
                <div
                    class="space-y-2 rounded-lg border border-border/80 bg-muted/40 p-4"
                >
                    <Label
                        class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ $t('radio.stations.title_effect_preview') }}
                    </Label>
                    <div
                        class="flex min-h-20 items-center justify-center overflow-visible rounded-md bg-background/80 p-4 shadow-inner"
                    >
                        <AndoruTextEffect
                            :text="form.name || $t('common.radio_station')"
                            :effect="form.settings_json.title_effect"
                            :trigger="form.settings_json.title_effect_trigger"
                            custom-class="text-xl font-bold"
                            :seed-color="
                                form.primary_color ||
                                form.settings_json.pwa_theme_color
                            "
                        />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Verified Station -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{
                    $t('radio.stations.verified_station')
                }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.verified_station_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="flex items-center justify-between border-b pb-4">
                    <div>
                        <Label
                            for="is_verified"
                            class="cursor-pointer text-sm font-semibold text-foreground"
                            >{{ $t('radio.stations.verified_station') }}</Label
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ $t('radio.stations.verified_station_desc') }}
                        </p>
                    </div>
                    <Checkbox
                        id="is_verified"
                        v-model:checked="form.is_verified"
                        :key="form.is_verified ? 'enabled' : 'disabled'"
                    />
                </div>

                <div
                    v-if="form.is_verified"
                    class="grid grid-cols-1 gap-4 pt-2 sm:grid-cols-2"
                >
                    <div class="space-y-2">
                        <Label for="verified-starts-at">{{
                            $t('radio.stations.verified_starts_at')
                        }}</Label>
                        <DatePicker
                            id="verified-starts-at"
                            v-model="form.verified_starts_at"
                        />
                        <InputError :message="form.errors.verified_starts_at" />
                    </div>
                    <div class="space-y-2">
                        <Label for="verified-ends-at">{{
                            $t('radio.stations.verified_ends_at')
                        }}</Label>
                        <DatePicker
                            id="verified-ends-at"
                            v-model="form.verified_ends_at"
                        />
                        <InputError :message="form.errors.verified_ends_at" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Social Media Links -->
        <Card v-if="form.is_verified" class="border-border bg-card">
            <CardContent class="pt-6">
                <SocialLinksEditor v-model="form.social_links" />
            </CardContent>
        </Card>

        <!-- Custom Slug / Route Alias -->
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{ $t('radio.stations.custom_slug') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.custom_slug_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="space-y-2">
                    <Label for="custom-slug">{{
                        $t('radio.stations.custom_slug')
                    }}</Label>
                    <Input
                        id="custom-slug"
                        v-model="form.custom_slug"
                        :placeholder="
                            $t('radio.stations.custom_slug_placeholder')
                        "
                    />
                    <InputError :message="form.errors.custom_slug" />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
