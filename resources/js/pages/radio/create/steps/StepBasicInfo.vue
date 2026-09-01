<script setup lang="ts">
import {
    Image as ImageIcon,
    Info,
    Sparkles,
    Trash2,
    Upload,
    Wand2,
} from '@lucide/vue';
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
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { generateSmartTags } from '@/constants/locationData';
import StationFrequencyField from '@/pages/radio/components/StationFrequencyField.vue';
import StationLocationFields from '@/pages/radio/components/StationLocationFields.vue';

const props = defineProps<{
    form: any;
    categories: any[];
    genres?: string[];
    rawTagsString: string;
    logoPreview: string | null;
    bannerPreview: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:rawTagsString', val: string): void;
    (e: 'fileSelect', event: Event, field: string): void;
    (e: 'removeImage', field: string): void;
    (e: 'openM3Studio'): void;
}>();

function handleAutoGenerateTags() {
    const generated = generateSmartTags({
        slug: props.form.slug,
        name: props.form.name,
        genre: props.form.genre,
        city: props.form.city,
        country: props.form.country,
        description: props.form.description,
    });

    if (generated.length > 0) {
        const existing = props.rawTagsString
            ? props.rawTagsString
                  .split(',')
                  .map((t) => t.trim())
                  .filter(Boolean)
            : [];

        const merged = Array.from(new Set([...existing, ...generated]));

        emit('update:rawTagsString', merged.join(', '));
    }
}
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-2 text-center">
            <h2 class="text-xl font-semibold">
                {{ $t('radio.stations.wizard.step_4') }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ $t('radio.stations.wizard.step_4_desc') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 pt-4 md:grid-cols-2">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for="name">{{
                            $t('radio.stations.name')
                        }}</Label>
                        <Input id="name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>
                    <StationFrequencyField :form="form" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="genre">{{
                            $t('radio.stations.genre')
                        }}</Label>
                        <Select v-model="form.genre">
                            <SelectTrigger class="w-full">
                                <SelectValue
                                    :placeholder="$t('radio.stations.genre')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="g in genres ?? []"
                                    :key="g"
                                    :value="g"
                                >
                                    {{ g }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.genre" />
                    </div>
                    <div class="space-y-2">
                        <Label for="category">{{
                            $t('radio.stations.category')
                        }}</Label>
                        <Select v-model="form.category_id">
                            <SelectTrigger class="w-full">
                                <SelectValue
                                    :placeholder="$t('radio.stations.category')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    :value="cat.id.toString()"
                                >
                                    {{ cat.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.category_id" />
                    </div>
                </div>

                <!-- Location fields (Country, City, Language) -->
                <StationLocationFields :form="form" />

                <div class="space-y-2">
                    <Label for="website">{{
                        $t('radio.stations.website')
                    }}</Label>
                    <Input
                        id="website"
                        v-model="form.website"
                        :placeholder="$t('radio.stations.website_placeholder')"
                    />
                </div>

                <div class="space-y-2">
                    <Label for="desc">{{
                        $t('radio.stations.description')
                    }}</Label>
                    <textarea
                        id="desc"
                        v-model="form.description"
                        rows="10"
                        class="flex min-h-[220px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                    ></textarea>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="tags">{{
                            $t('radio.stations.tags')
                        }}</Label>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-6 text-[11px] font-medium text-primary hover:text-primary"
                            @click="handleAutoGenerateTags"
                        >
                            <Wand2 class="mr-1 size-3" />
                            {{ $t('radio.stations.auto_generate_tags') }}
                        </Button>
                    </div>
                    <Input
                        id="tags"
                        :model-value="rawTagsString"
                        :placeholder="$t('radio.stations.tags_placeholder')"
                        @update:model-value="
                            emit('update:rawTagsString', $event as string)
                        "
                    />
                </div>
            </div>

            <!-- Logo and cover banner uploads with cropping -->
            <div class="space-y-6">
                <div
                    class="flex items-center justify-between border-b border-border pb-2"
                >
                    <h3 class="text-sm font-semibold">
                        {{ $t('radio.stations.branding_media') }}
                    </h3>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-7 gap-1 border-primary/30 text-xs font-semibold text-primary hover:bg-primary/10"
                        @click="emit('openM3Studio')"
                    >
                        <Sparkles class="size-3.5" />
                        <span>{{ $t('radio.stations.m3_generator_btn') }}</span>
                    </Button>
                </div>

                <!-- Logo upload -->
                <div class="space-y-2">
                    <div class="flex items-center gap-1.5">
                        <Label>{{ $t('radio.stations.logo') }}</Label>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Info
                                    class="size-3.5 cursor-help text-muted-foreground"
                                />
                            </TooltipTrigger>
                            <TooltipContent>
                                {{ $t('radio.stations.logo_hint') }}
                            </TooltipContent>
                        </Tooltip>
                    </div>
                    <div class="flex items-center gap-4">
                        <div
                            class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-dashed border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                class="size-full object-cover"
                                :alt="$t('radio.stations.m3_logo_preview')"
                            />
                            <ImageIcon
                                v-else
                                class="size-6 text-muted-foreground"
                            />
                        </div>
                        <div class="flex-1 space-y-1.5">
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="relative cursor-pointer overflow-hidden"
                                >
                                    <Upload class="mr-1 size-3" />
                                    <span>{{
                                        $t('radio.stations.upload_logo')
                                    }}</span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        class="absolute inset-0 cursor-pointer opacity-0"
                                        @change="
                                            emit('fileSelect', $event, 'logo')
                                        "
                                    />
                                </Button>
                                <Button
                                    v-if="logoPreview"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-red-500 hover:text-red-600"
                                    @click="emit('removeImage', 'logo')"
                                >
                                    <Trash2 class="size-3" />
                                </Button>
                            </div>
                            <InputError :message="form.errors.logo" />
                        </div>
                    </div>
                </div>

                <!-- Banner upload -->
                <div class="space-y-2">
                    <div class="flex items-center gap-1.5">
                        <Label>{{ $t('radio.stations.banner') }}</Label>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Info
                                    class="size-3.5 cursor-help text-muted-foreground"
                                />
                            </TooltipTrigger>
                            <TooltipContent>
                                {{ $t('radio.stations.banner_hint') }}
                            </TooltipContent>
                        </Tooltip>
                    </div>
                    <div class="space-y-3">
                        <div
                            class="flex aspect-video w-full items-center justify-center overflow-hidden rounded-lg border border-dashed border-border bg-muted shadow-inner"
                        >
                            <img
                                v-if="bannerPreview"
                                :src="bannerPreview"
                                class="h-full w-full object-cover"
                                :alt="$t('radio.stations.m3_banner_preview')"
                            />
                            <ImageIcon
                                v-else
                                class="size-8 text-muted-foreground"
                            />
                        </div>
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="relative cursor-pointer overflow-hidden"
                            >
                                <Upload class="mr-1 size-3" />
                                <span>{{
                                    $t('radio.stations.upload_banner')
                                }}</span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="absolute inset-0 cursor-pointer opacity-0"
                                    @change="
                                        emit('fileSelect', $event, 'banner')
                                    "
                                />
                            </Button>
                            <Button
                                v-if="bannerPreview"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-red-500 hover:text-red-600"
                                @click="emit('removeImage', 'banner')"
                            >
                                <Trash2 class="size-3" />
                            </Button>
                        </div>
                        <InputError :message="form.errors.banner" />
                    </div>
                </div>

                <!-- Meta / Status -->
                <div
                    class="grid grid-cols-2 gap-4 rounded-lg border border-border bg-muted/20 p-4"
                >
                    <div class="space-y-2">
                        <Label for="status">{{
                            $t('radio.stations.status')
                        }}</Label>
                        <Select v-model="form.status">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="draft">{{
                                    $t('radio.stations.draft')
                                }}</SelectItem>
                                <SelectItem value="published">{{
                                    $t('radio.stations.published')
                                }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <Label for="visibility">{{
                            $t('radio.stations.visibility')
                        }}</Label>
                        <Select v-model="form.visibility">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="public">{{
                                    $t('radio.stations.public')
                                }}</SelectItem>
                                <SelectItem value="private">{{
                                    $t('radio.stations.private')
                                }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
