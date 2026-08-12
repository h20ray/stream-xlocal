<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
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
                class="flex flex-row items-start justify-between gap-4 border-b"
            >
                <div class="space-y-1">
                    <CardTitle class="text-lg font-semibold">
                        {{ $t('settings.profile.identity_title') }}
                    </CardTitle>
                    <CardDescription>
                        {{ $t('settings.profile.identity_description') }}
                    </CardDescription>
                </div>
                <Button
                    :disabled="form.processing"
                    @click="submit"
                    class="shrink-0 shadow-sm"
                >
                    {{
                        form.processing
                            ? $t('common.states.saving')
                            : $t('common.actions.save')
                    }}
                </Button>
            </CardHeader>

            <CardContent class="space-y-6">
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label
                            for="profile_username"
                            class="text-sm font-medium"
                        >
                            {{ $t('settings.profile.handle_label') }}
                        </Label>
                        <Input
                            id="profile_username"
                            v-model="form.username"
                            class="mt-0"
                            :placeholder="
                                $t('settings.profile.handle_placeholder')
                            "
                            maxlength="30"
                        />
                        <InputError :message="form.errors.username" />
                        <p class="text-xs text-muted-foreground">
                            {{
                                $t('settings.profile.handle_hint', {
                                    url: `/x/${form.username}`,
                                })
                            }}
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <Label
                            for="profile_location"
                            class="text-sm font-medium"
                        >
                            {{ $t('settings.profile.location_label') }}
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
                </div>

                <div class="grid gap-2">
                    <Label for="profile_bio" class="text-sm font-medium">
                        {{ $t('settings.profile.bio_label') }}
                    </Label>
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

                <div class="grid gap-2">
                    <Label for="profile_website" class="text-sm font-medium">
                        {{ $t('settings.profile.website_label') }}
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
            </CardContent>
        </Card>

        <ProfileVisibilityCard
            v-model="form.visibility"
            :error="form.errors.visibility"
        />
    </div>
</template>
