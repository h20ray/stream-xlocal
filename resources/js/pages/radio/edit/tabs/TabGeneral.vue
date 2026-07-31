<script setup lang="ts">
import { Wand2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import TagInput from '@/components/ui/tag-input/TagInput.vue';
import {
    COUNTRIES,
    INDONESIA_TOP_CITIES,
    LANGUAGES,
    generateSmartTags,
} from '@/constants/locationData';

const props = defineProps<{
    form: any;
    categories: any;
    genres: string[];
    rawTagsString: string;
}>();

const emit = defineEmits<{
    (e: 'update:rawTagsString', value: string): void;
}>();

const isCustomCity = ref(false);

const availableCities = computed(() => {
    if (
        props.form.city &&
        !INDONESIA_TOP_CITIES.includes(props.form.city) &&
        !isCustomCity.value
    ) {
        return [props.form.city, ...INDONESIA_TOP_CITIES];
    }

    return INDONESIA_TOP_CITIES;
});

function handleCitySelect(value: any) {
    if (!value || typeof value !== 'string') {
        return;
    }

    if (value === '__custom__') {
        isCustomCity.value = true;
        props.form.city = '';
    } else {
        isCustomCity.value = false;
        props.form.city = value;
    }
}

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

watch(
    () => props.form.slug,
    (newSlug) => {
        if (newSlug && !props.rawTagsString) {
            handleAutoGenerateTags();
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border py-4">
                <CardTitle>{{ $t('radio.stations.general_info') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.general_info_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4 pt-4">
                <div class="space-y-2">
                    <Label for="name">{{ $t('radio.stations.name') }}</Label>
                    <Input id="name" v-model="form.name" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="genre">{{
                            $t('radio.stations.genre')
                        }}</Label>
                        <Select v-model="form.genre">
                            <SelectTrigger class="w-full">
                                <SelectValue
                                    :placeholder="
                                        $t('radio.stations.select_genre')
                                    "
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
                                    :placeholder="
                                        $t('radio.stations.select_category')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="cat in categories.data"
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

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <!-- Country Select -->
                    <div class="space-y-2">
                        <Label for="country">{{
                            $t('radio.stations.country')
                        }}</Label>
                        <Select v-model="form.country">
                            <SelectTrigger id="country" class="w-full">
                                <SelectValue
                                    :placeholder="
                                        $t('radio.stations.select_country')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="c in COUNTRIES"
                                    :key="c.code"
                                    :value="c.code"
                                >
                                    {{ c.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.country" />
                    </div>

                    <!-- City Select / Write-in -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label for="city">{{
                                $t('radio.stations.city')
                            }}</Label>
                            <button
                                v-if="
                                    form.country === 'Indonesia' && !isCustomCity
                                "
                                type="button"
                                class="text-[11px] font-medium text-primary hover:underline"
                                @click="
                                    isCustomCity = true;
                                    form.city = '';
                                "
                            >
                                + {{ $t('radio.stations.custom_city') }}
                            </button>
                            <button
                                v-else-if="
                                    form.country === 'Indonesia' && isCustomCity
                                "
                                type="button"
                                class="text-[11px] font-medium text-primary hover:underline"
                                @click="isCustomCity = false"
                            >
                                {{ $t('radio.stations.select_from_list') }}
                            </button>
                        </div>

                        <Select
                            v-if="form.country === 'Indonesia' && !isCustomCity"
                            :model-value="form.city"
                            @update:model-value="handleCitySelect"
                        >
                            <SelectTrigger id="city" class="w-full">
                                <SelectValue
                                    :placeholder="
                                        $t('radio.stations.select_city')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent class="max-h-60">
                                <SelectItem
                                    v-for="city in availableCities"
                                    :key="city"
                                    :value="city"
                                >
                                    {{ city }}
                                </SelectItem>
                                <SelectItem
                                    value="__custom__"
                                    class="font-medium text-primary"
                                >
                                    + {{ $t('radio.stations.other_custom_city') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Input
                            v-else
                            id="city"
                            v-model="form.city"
                            :placeholder="$t('radio.stations.city_placeholder')"
                        />
                        <InputError :message="form.errors.city" />
                    </div>

                    <!-- Language Select -->
                    <div class="space-y-2">
                        <Label for="language">{{
                            $t('radio.stations.language')
                        }}</Label>
                        <Select v-model="form.language">
                            <SelectTrigger id="language" class="w-full">
                                <SelectValue
                                    :placeholder="
                                        $t('radio.stations.select_language')
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="l in LANGUAGES"
                                    :key="l.code"
                                    :value="l.code"
                                >
                                    {{ l.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.language" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label for="website">{{
                        $t('radio.stations.website')
                    }}</Label>
                    <Input id="website" v-model="form.website" />
                </div>

                <div class="space-y-2">
                    <Label for="desc">{{
                        $t('radio.stations.description')
                    }}</Label>
                    <textarea
                        id="desc"
                        v-model="form.description"
                        rows="4"
                        class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    ></textarea>
                </div>

                <!-- Tags & Smart Auto-Fill -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label for="tags">{{
                            $t('radio.stations.tags')
                        }}</Label>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-6 gap-1 px-2 text-xs font-medium text-primary hover:bg-primary/10"
                            :title="$t('radio.stations.auto_generate_tags_hint')"
                            @click="handleAutoGenerateTags"
                        >
                            <Wand2 class="size-3 text-primary" />
                            <span>{{ $t('radio.stations.auto_generate_tags') }}</span>
                        </Button>
                    </div>
                    <TagInput
                        id="tags"
                        :model-value="rawTagsString"
                        :placeholder="$t('radio.stations.tags_placeholder')"
                        @update:model-value="
                            emit('update:rawTagsString', $event)
                        "
                    />
                    <p class="text-[11px] text-muted-foreground">
                        {{ $t('radio.stations.auto_generate_tags_hint') }}
                    </p>
                    <InputError :message="form.errors.tags" />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
