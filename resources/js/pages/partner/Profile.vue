<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Radio, Share2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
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
import { Textarea } from '@/components/ui/textarea';

interface CategoryOption {
    id: number;
    name: string;
}

interface StationProps {
    id: number;
    name: string;
    description: string | null;
    frequency: string | null;
    category_id: number | null;
    genre: string | null;
    language: string | null;
    city: string | null;
    country: string | null;
    website: string | null;
    broadcast_since: string | null;
    social_links: Record<string, string | null> | null;
}

const props = defineProps<{
    station: StationProps;
    categories: CategoryOption[];
}>();

const { t } = useI18n();

const social = props.station.social_links ?? {};

const form = useForm({
    name: props.station.name ?? '',
    description: props.station.description ?? '',
    frequency: props.station.frequency ?? '',
    category_id: props.station.category_id
        ? String(props.station.category_id)
        : '',
    genre: props.station.genre ?? '',
    language: props.station.language ?? '',
    city: props.station.city ?? '',
    country: props.station.country ?? '',
    website: props.station.website ?? '',
    broadcast_since: props.station.broadcast_since ?? '',
    social_links: {
        instagram: social.instagram ?? '',
        facebook: social.facebook ?? '',
        twitter: social.twitter ?? '',
        youtube: social.youtube ?? '',
        tiktok: social.tiktok ?? '',
        whatsapp: social.whatsapp ?? '',
    },
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        category_id: data.category_id ? Number(data.category_id) : null,
    })).post('/partner/profile', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="t('partner.profile.title')" />

    <form class="space-y-6" @submit.prevent="submit">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight">
                    {{ t('partner.profile.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('partner.profile.subtitle') }}
                </p>
            </div>

            <Button type="submit" :disabled="form.processing">
                {{
                    form.processing
                        ? t('partner.profile.saving')
                        : t('partner.profile.save')
                }}
            </Button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- General Info -->
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Radio class="size-5 text-primary" />
                        {{ t('partner.profile.general_info') }}
                    </CardTitle>
                    <CardDescription>
                        {{ t('partner.profile.general_info_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="name">
                                {{ t('partner.profile.name') }}
                            </Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="space-y-2 sm:col-span-2">
                            <Label for="description">
                                {{ t('partner.profile.description') }}
                            </Label>
                            <Textarea
                                id="description"
                                v-model="form.description"
                                rows="4"
                            />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="space-y-2">
                            <Label for="frequency">
                                {{ t('partner.profile.frequency') }}
                            </Label>
                            <Input
                                id="frequency"
                                v-model="form.frequency"
                                type="text"
                                :placeholder="
                                    t('partner.profile.frequency_placeholder')
                                "
                            />
                            <InputError :message="form.errors.frequency" />
                        </div>

                        <div class="space-y-2">
                            <Label for="category_id">
                                {{ t('partner.profile.category') }}
                            </Label>
                            <Select v-model="form.category_id">
                                <SelectTrigger id="category_id">
                                    <SelectValue
                                        :placeholder="
                                            t(
                                                'partner.profile.category_placeholder',
                                            )
                                        "
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="cat in categories"
                                        :key="cat.id"
                                        :value="String(cat.id)"
                                    >
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.category_id" />
                        </div>

                        <div class="space-y-2">
                            <Label for="genre">
                                {{ t('partner.profile.genre') }}
                            </Label>
                            <Input
                                id="genre"
                                v-model="form.genre"
                                type="text"
                            />
                            <InputError :message="form.errors.genre" />
                        </div>

                        <div class="space-y-2">
                            <Label for="language">
                                {{ t('partner.profile.language') }}
                            </Label>
                            <Input
                                id="language"
                                v-model="form.language"
                                type="text"
                            />
                            <InputError :message="form.errors.language" />
                        </div>

                        <div class="space-y-2">
                            <Label for="city">
                                {{ t('partner.profile.city') }}
                            </Label>
                            <Input id="city" v-model="form.city" type="text" />
                            <InputError :message="form.errors.city" />
                        </div>

                        <div class="space-y-2">
                            <Label for="country">
                                {{ t('partner.profile.country') }}
                            </Label>
                            <Input
                                id="country"
                                v-model="form.country"
                                type="text"
                            />
                            <InputError :message="form.errors.country" />
                        </div>

                        <div class="space-y-2">
                            <Label for="website">
                                {{ t('partner.profile.website') }}
                            </Label>
                            <Input
                                id="website"
                                v-model="form.website"
                                type="url"
                                :placeholder="
                                    t('partner.profile.website_placeholder')
                                "
                            />
                            <InputError :message="form.errors.website" />
                        </div>

                        <div class="space-y-2">
                            <Label for="broadcast_since">
                                {{ t('partner.profile.broadcast_since') }}
                            </Label>
                            <Input
                                id="broadcast_since"
                                v-model="form.broadcast_since"
                                type="date"
                            />
                            <InputError
                                :message="form.errors.broadcast_since"
                            />
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Social Links -->
            <Card class="lg:col-span-1">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Share2 class="size-5 text-primary" />
                        {{ t('partner.profile.social_links') }}
                    </CardTitle>
                    <CardDescription>
                        {{ t('partner.profile.social_links_desc') }}
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="social_instagram">
                            {{ t('partner.profile.instagram') }}
                        </Label>
                        <Input
                            id="social_instagram"
                            v-model="form.social_links.instagram"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.instagram'
                                ]
                            "
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="social_facebook">
                            {{ t('partner.profile.facebook') }}
                        </Label>
                        <Input
                            id="social_facebook"
                            v-model="form.social_links.facebook"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.facebook'
                                ]
                            "
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="social_twitter">
                            {{ t('partner.profile.twitter') }}
                        </Label>
                        <Input
                            id="social_twitter"
                            v-model="form.social_links.twitter"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.twitter'
                                ]
                            "
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="social_youtube">
                            {{ t('partner.profile.youtube') }}
                        </Label>
                        <Input
                            id="social_youtube"
                            v-model="form.social_links.youtube"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.youtube'
                                ]
                            "
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="social_tiktok">
                            {{ t('partner.profile.tiktok') }}
                        </Label>
                        <Input
                            id="social_tiktok"
                            v-model="form.social_links.tiktok"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.tiktok'
                                ]
                            "
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="social_whatsapp">
                            {{ t('partner.profile.whatsapp') }}
                        </Label>
                        <Input
                            id="social_whatsapp"
                            v-model="form.social_links.whatsapp"
                            type="text"
                            :placeholder="
                                t('partner.profile.social_placeholder')
                            "
                        />
                        <InputError
                            :message="
                                (form.errors as Record<string, string>)[
                                    'social_links.whatsapp'
                                ]
                            "
                        />
                    </div>
                </CardContent>
            </Card>
        </div>
    </form>
</template>
