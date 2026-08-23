<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, Globe, Lock, MapPin, Pencil } from '@lucide/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import type { ProfileInfo } from './types';

defineProps<{
    profile: ProfileInfo;
}>();

const { getInitials } = useInitials();
</script>

<template>
    <div class="relative overflow-hidden rounded-2xl bg-card shadow-xl">
        <!-- Banner -->
        <div class="relative h-40 sm:h-52">
            <img
                v-if="profile.banner_url"
                :src="profile.banner_url"
                :alt="profile.name"
                class="h-full w-full object-cover"
            />
            <div
                v-else
                class="h-full w-full bg-gradient-to-r from-primary/30 via-primary/10 to-transparent"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-card via-card/40 to-transparent"
            />

            <div class="absolute top-4 right-4 flex items-center gap-2">
                <Badge
                    v-if="profile.visibility === 'private' && profile.is_owner"
                    variant="outline"
                    class="gap-1 border-border/60 bg-background/60 backdrop-blur-md"
                >
                    <Lock class="size-3" />
                    {{ $t('profile.hero.private_badge') }}
                </Badge>
                <Button
                    v-if="profile.is_owner"
                    as-child
                    size="sm"
                    variant="secondary"
                    class="gap-1.5 backdrop-blur-md"
                >
                    <Link :href="edit()">
                        <Pencil class="size-3.5" />
                        {{ $t('profile.hero.edit_profile') }}
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Identity -->
        <div class="relative px-6 pb-6">
            <div class="-mt-12 sm:-mt-14">
                <div class="flex items-end gap-4">
                    <Avatar
                        class="size-24 rounded-2xl border-4 border-card shadow-lg sm:size-28"
                    >
                        <AvatarImage
                            v-if="profile.avatar_url"
                            :src="profile.avatar_url"
                            :alt="profile.name"
                        />
                        <AvatarFallback class="rounded-2xl text-3xl">
                            {{ getInitials(profile.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="pb-1">
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ profile.name }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            @{{ profile.username }}
                        </p>
                    </div>
                </div>
            </div>

            <p
                v-if="profile.bio"
                class="mt-4 max-w-2xl text-sm leading-relaxed text-muted-foreground"
            >
                {{ profile.bio }}
            </p>

            <div
                class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted-foreground"
            >
                <span
                    v-if="profile.location"
                    class="inline-flex items-center gap-1.5"
                >
                    <MapPin class="size-4" />
                    {{ profile.location }}
                </span>
                <span
                    v-if="profile.website"
                    class="inline-flex items-center gap-1.5"
                >
                    <Globe class="size-4" />
                    <a
                        :href="profile.website"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-foreground underline-offset-4 hover:underline"
                    >
                        {{ profile.website }}
                    </a>
                </span>
                <span
                    v-if="profile.member_since"
                    class="inline-flex items-center gap-1.5"
                >
                    <Calendar class="size-4" />
                    {{
                        $t('profile.hero.member_since', {
                            date: profile.member_since,
                        })
                    }}
                </span>
            </div>
        </div>
    </div>
</template>
