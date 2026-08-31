<script setup lang="ts">
import { Wand2 } from '@lucide/vue';
import { watch } from 'vue';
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
import { generateSmartTags } from '@/constants/locationData';
import StationLocationFields from '@/pages/radio/components/StationLocationFields.vue';

const props = defineProps<{
    form: any;
    categories: any;
    genres: string[];
    rawTagsString: string;
}>();

const emit = defineEmits<{
    (e: 'update:rawTagsString', value: string): void;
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
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="space-y-2 sm:col-span-2">
                        <Label for="name">{{
                            $t('radio.stations.name')
                        }}</Label>
                        <Input id="name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="space-y-2">
                        <Label for="frequency">{{
                            $t('radio.stations.frequency')
                        }}</Label>
                        <Input
                            id="frequency"
                            v-model="form.frequency"
                            :placeholder="
                                $t('radio.stations.frequency_placeholder')
                            "
                        />
                        <InputError :message="form.errors.frequency" />
                    </div>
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

                <!-- Location fields (Country, City, Language) -->
                <StationLocationFields :form="form" />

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
                        class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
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
                            :title="
                                $t('radio.stations.auto_generate_tags_hint')
                            "
                            @click="handleAutoGenerateTags"
                        >
                            <Wand2 class="size-3 text-primary" />
                            <span>{{
                                $t('radio.stations.auto_generate_tags')
                            }}</span>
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
