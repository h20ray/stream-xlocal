<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ExternalLink, Globe, MapPin } from '@lucide/vue';
import { update } from '@/actions/Modules/Profile/Http/Controllers/XLocalProfileSettingsController';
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
import ProfileImageFields from '@/pages/settings/profile/ProfileImageFields.vue';
import ProfileVisibilityCard from '@/pages/settings/profile/ProfileVisibilityCard.vue';
import type { ProfileIdentityData } from './types';

const props = defineProps<{
    identity: ProfileIdentityData;
}>();

const form = useForm({
    name: props.identity.name ?? '',
    username: props.identity.username,
    bio: props.identity.bio ?? '',
    location: props.identity.location ?? '',
    website: props.identity.website ?? '',
    visibility: props.identity.visibility,
    avatar: null as File | null,
    banner: null as File | null,
    remove_avatar: false,
    remove_banner: false,
});

function handleImageError(event: {
    kind: 'avatar' | 'banner';
    message: string;
}) {
    form.errors[event.kind] = event.message;
}

function submit(): void {
    form.patch(update.url());
}
</script>

<template>
    <div class="space-y-6">
        <Card class="border-border bg-card shadow-sm">
            <CardHeader
                class="flex flex-col gap-4 border-b sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="space-y-1">
                    <CardTitle class="text-lg font-semibold">
                        {{ $t('settings.profile.identity_title') }}
                    </CardTitle>
                    <CardDescription>
                        {{ $t('settings.profile.identity_description') }}
                    </CardDescription>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        v-if="form.username"
                        variant="outline"
                        size="sm"
                        as-child
                        class="gap-1.5"
                    >
                        <Link :href="`/x/${form.username}`">
                            <ExternalLink class="size-3.5" />
                            <span>{{
                                $t('settings.profile.view_public_profile')
                            }}</span>
                        </Link>
                    </Button>
                    <Button
                        :disabled="form.processing"
                        @click="submit"
                        class="shrink-0 shadow-xs"
                    >
                        {{
                            form.processing
                                ? $t('common.states.saving')
                                : $t('common.actions.save')
                        }}
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="space-y-6 pt-6">
                <!-- Cover Banner & Avatar Social Header -->
                <ProfileImageFields
                    v-model:avatar="form.avatar"
                    v-model:banner="form.banner"
                    v-model:remove-avatar="form.remove_avatar"
                    v-model:remove-banner="form.remove_banner"
                    :avatar-url="props.identity.avatar_url"
                    :banner-url="props.identity.banner_url"
                    :avatar-error="form.errors.avatar"
                    :banner-error="form.errors.banner"
                    @error="handleImageError"
                />

                <!-- Display Name & Handle -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="profile_name" class="text-sm font-medium">
                            {{ $t('settings.profile.name_label') }}
                        </Label>
                        <Input
                            id="profile_name"
                            v-model="form.name"
                            class="mt-0"
                            :placeholder="
                                $t('settings.profile.name_placeholder')
                            "
                            maxlength="255"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="profile_username"
                            class="text-sm font-medium"
                        >
                            {{ $t('settings.profile.handle_label') }}
                        </Label>
                        <div class="relative flex items-center">
                            <span
                                class="absolute left-3 text-sm text-muted-foreground select-none"
                                >@</span
                            >
                            <Input
                                id="profile_username"
                                v-model="form.username"
                                class="mt-0 pl-7"
                                :placeholder="
                                    $t('settings.profile.handle_placeholder')
                                "
                                maxlength="30"
                            />
                        </div>
                        <InputError :message="form.errors.username" />
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t('settings.profile.handle_hint', {
                                    url: `/x/${form.username}`,
                                })
                            }}
                        </p>
                    </div>
                </div>

                <!-- Bio -->
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="profile_bio" class="text-sm font-medium">
                            {{ $t('settings.profile.bio_label') }}
                        </Label>
                        <span class="text-xs text-muted-foreground">
                            {{ form.bio?.length || 0 }} / 500
                        </span>
                    </div>
                    <textarea
                        id="profile_bio"
                        v-model="form.bio"
                        rows="3"
                        maxlength="500"
                        data-slot="textarea"
                        :placeholder="$t('settings.profile.bio_placeholder')"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:opacity-50 md:text-sm"
                    />
                    <InputError :message="form.errors.bio" />
                </div>

                <!-- Location & Website -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label
                            for="profile_location"
                            class="flex items-center gap-1.5 text-sm font-medium"
                        >
                            <MapPin class="size-3.5 text-muted-foreground" />
                            <span>{{
                                $t('settings.profile.location_label')
                            }}</span>
                        </Label>
                        <Input
                            id="profile_location"
                            v-model="form.location"
                            class="mt-0"
                            :placeholder="
                                $t('settings.profile.location_placeholder')
                            "
                            maxlength="120"
                        />
                        <InputError :message="form.errors.location" />
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="profile_website"
                            class="flex items-center gap-1.5 text-sm font-medium"
                        >
                            <Globe class="size-3.5 text-muted-foreground" />
                            <span>{{
                                $t('settings.profile.website_label')
                            }}</span>
                        </Label>
                        <Input
                            id="profile_website"
                            v-model="form.website"
                            type="url"
                            class="mt-0"
                            :placeholder="
                                $t('settings.profile.website_placeholder')
                            "
                        />
                        <InputError :message="form.errors.website" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Privacy & Visibility Selection -->
        <ProfileVisibilityCard
            v-model="form.visibility"
            :error="form.errors.visibility"
        />
    </div>
</template>
