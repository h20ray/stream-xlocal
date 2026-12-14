<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Loader2, Save } from '@lucide/vue';
import { ref } from 'vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { update as settingsUpdate } from '@/routes/admin/banner/settings';

interface BannerSettings {
    banner_autoplay_interval_ms: number;
    banner_transition: string;
    banner_enabled: boolean;
    banner_show_indicators: boolean;
    banner_show_arrows: boolean;
}

const props = defineProps<{
    settings: BannerSettings;
}>();

const form = ref({ ...props.settings });
const saving = ref(false);

function submit() {
    saving.value = true;
    router.post(settingsUpdate.url(), form.value, {
        preserveScroll: true,
        onFinish: () => {
            saving.value = false;
        },
    });
}
</script>

<template>
    <div>
        <Head :title="$t('banner.settings.page_title')" />

        <div class="space-y-6 p-6">
            <!-- Header -->
            <AdminPageHeader
                :title="$t('banner.settings.page_title')"
                :description="$t('banner.settings.page_description')"
            >
                <template #actions>
                    <Button
                        type="button"
                        :disabled="saving"
                        class="shadow-sm"
                        @click="submit"
                    >
                        <Loader2
                            v-if="saving"
                            class="mr-2 size-4 animate-spin"
                        />
                        <Save v-else class="mr-2 size-4" />
                        {{
                            saving
                                ? $t('common.states.saving')
                                : $t('banner.banners.save')
                        }}
                    </Button>
                </template>
            </AdminPageHeader>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Slider Behaviour Card -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b border-border">
                        <CardTitle class="text-lg font-semibold">
                            {{ $t('banner.settings.page_title') }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-6 pt-6">
                        <!-- Global enable -->
                        <div class="flex items-start gap-3">
                            <Checkbox
                                id="banner-enabled"
                                :checked="form.banner_enabled"
                                :key="
                                    form.banner_enabled ? 'enabled' : 'disabled'
                                "
                                class="mt-0.5"
                                @update:checked="
                                    (val) => (form.banner_enabled = !!val)
                                "
                            />
                            <div class="space-y-1">
                                <Label
                                    for="banner-enabled"
                                    class="cursor-pointer text-sm font-medium text-foreground/90"
                                    >{{ $t('banner.settings.enabled') }}</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{ $t('banner.settings.enabled_desc') }}
                                </p>
                            </div>
                        </div>

                        <!-- Autoplay interval -->
                        <div class="space-y-2">
                            <Label
                                for="banner-interval"
                                class="text-sm font-medium text-foreground/90"
                                >{{
                                    $t('banner.settings.autoplay_interval')
                                }}</Label
                            >
                            <Input
                                id="banner-interval"
                                v-model.number="
                                    form.banner_autoplay_interval_ms
                                "
                                type="number"
                                min="1000"
                                max="30000"
                                step="500"
                            />
                            <p class="text-xs text-muted-foreground">
                                {{
                                    $t('banner.settings.autoplay_interval_desc')
                                }}
                            </p>
                        </div>

                        <!-- Transition -->
                        <div class="space-y-2">
                            <Label
                                for="banner-transition"
                                class="text-sm font-medium text-foreground/90"
                                >{{ $t('banner.settings.transition') }}</Label
                            >
                            <Select v-model="form.banner_transition">
                                <SelectTrigger
                                    id="banner-transition"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="fade">{{
                                        $t('banner.settings.transition_fade')
                                    }}</SelectItem>
                                    <SelectItem value="slide">{{
                                        $t('banner.settings.transition_slide')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <p class="text-xs text-muted-foreground">
                                {{ $t('banner.settings.transition_desc') }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- UI Controls Card -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b border-border">
                        <CardTitle class="text-lg font-semibold">
                            {{ $t('banner.settings.title') }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-6 pt-6">
                        <!-- Show indicators -->
                        <div class="flex items-start gap-3">
                            <Checkbox
                                id="banner-indicators"
                                :checked="form.banner_show_indicators"
                                :key="
                                    form.banner_show_indicators
                                        ? 'enabled'
                                        : 'disabled'
                                "
                                class="mt-0.5"
                                @update:checked="
                                    (val) =>
                                        (form.banner_show_indicators = !!val)
                                "
                            />
                            <div class="space-y-1">
                                <Label
                                    for="banner-indicators"
                                    class="cursor-pointer text-sm font-medium text-foreground/90"
                                    >{{
                                        $t('banner.settings.show_indicators')
                                    }}</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        $t(
                                            'banner.settings.show_indicators_desc',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- Show navigation arrows -->
                        <div class="flex items-start gap-3">
                            <Checkbox
                                id="banner-arrows"
                                :checked="form.banner_show_arrows"
                                :key="
                                    form.banner_show_arrows
                                        ? 'enabled'
                                        : 'disabled'
                                "
                                class="mt-0.5"
                                @update:checked="
                                    (val) => (form.banner_show_arrows = !!val)
                                "
                            />
                            <div class="space-y-1">
                                <Label
                                    for="banner-arrows"
                                    class="cursor-pointer text-sm font-medium text-foreground/90"
                                    >{{
                                        $t('banner.settings.show_arrows')
                                    }}</Label
                                >
                                <p class="text-xs text-muted-foreground">
                                    {{ $t('banner.settings.show_arrows_desc') }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
