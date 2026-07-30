<script setup lang="ts">
import InputError from '@/components/InputError.vue';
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

defineProps<{
    form: any;
    categories: any;
    genres: string[];
    rawTagsString: string;
}>();

const emit = defineEmits<{
    (e: 'update:rawTagsString', value: string): void;
}>();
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
                    <div class="space-y-2">
                        <Label for="country">{{
                            $t('radio.stations.country')
                        }}</Label>
                        <Input id="country" v-model="form.country" />
                    </div>
                    <div class="space-y-2">
                        <Label for="city">{{
                            $t('radio.stations.city')
                        }}</Label>
                        <Input id="city" v-model="form.city" />
                    </div>
                    <div class="space-y-2">
                        <Label for="language">{{
                            $t('radio.stations.language')
                        }}</Label>
                        <Input id="language" v-model="form.language" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label for="website">{{
                        $t('radio.stations.website')
                    }}</Label>
                    <Input id="website" v-model="form.website" />
                </div>

                <div class="space-y-2">
                    <Label for="tags">{{ $t('radio.stations.tags') }}</Label>
                    <Input
                        id="tags"
                        :model-value="rawTagsString"
                        @update:model-value="
                            emit('update:rawTagsString', $event as string)
                        "
                    />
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
            </CardContent>
        </Card>
    </div>
</template>
