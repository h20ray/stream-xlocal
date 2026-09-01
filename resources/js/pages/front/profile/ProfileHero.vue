<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, Globe, Lock, MapPin, Pencil } from '@lucide/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import type { ProfileInfo } from './types';

const props = withDefaults(
    defineProps<{
        profile: ProfileInfo;
        /**
         * Bleed the banner to the edges of the containing page. ProfileHero is
         * designed to sit at the top of the padded front layout (`p-6` scroll
         * container); when embedded elsewhere set `bleed` to false so the banner
         * stays inside its parent's padding.
         */
        bleed?: boolean;
    }>(),
    {
        bleed: true,
    },
);

const { getInitials } = useInitials();
</script>

<template>
    <div class="mb-2" :class="props.bleed ? '-mx-6 -mt-6' : ''">
        <div class="relative h-52 w-full overflow-hidden sm:h-64 md:h-72">
            <!-- Banner image -->
            <img
                v-if="profile.banner_url"
                :src="profile.banner_url"
                :alt="profile.name"
                class="size-full object-cover"
            />
            <div
                v-else
                class="size-full bg-gradient-to-br from-muted to-muted/50"
            />

            <!-- Gradient overlay (smooth 2-stop fade) -->
            <div
                class="absolute inset-x-0 top-0 -bottom-4 bg-gradient-to-t from-background to-transparent"
            />

            <!-- Top Actions -->
            <div class="absolute top-4 right-4 z-10 flex items-center gap-2">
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
                    class="gap-1.5 border border-input bg-background/80 text-foreground shadow-xs backdrop-blur-md hover:bg-accent dark:border-white/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/20"
                >
                    <Link :href="edit()">
                        <Pencil class="size-3.5" />
                        {{ $t('profile.hero.edit_profile') }}
                    </Link>
                </Button>
            </div>

            <!-- Content anchored to bottom of banner (DESKTOP) -->
            <div class="absolute inset-x-0 bottom-0 hidden px-6 pb-5 sm:block">
                <div class="flex items-end gap-4">
                    <Avatar
                        class="size-24 shrink-0 rounded-2xl border-4 border-background bg-card shadow-xl sm:size-28"
                    >
                        <AvatarImage
                            v-if="profile.avatar_url"
                            :src="profile.avatar_url"
                            :alt="profile.name"
                        />
                        <AvatarFallback
                            class="rounded-2xl text-2xl font-bold sm:text-3xl"
                        >
                            {{ getInitials(profile.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="min-w-0 flex-1 pb-1">
                        <h1
                            class="truncate text-2xl font-bold tracking-tight text-foreground sm:text-3xl"
                        >
                            {{ profile.name }}
                        </h1>
                        <p
                            class="truncate text-sm font-medium text-muted-foreground"
                        >
                            @{{ profile.username }}
                        </p>
                        <p
                            v-if="profile.bio"
                            class="mt-2 line-clamp-2 max-w-2xl text-sm leading-relaxed text-foreground/90"
                        >
                            {{ profile.bio }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- MOBILE ONLY LAYOUT (Facebook overflow style) -->
        <div class="block px-4 sm:hidden">
            <div
                class="relative z-10 mx-auto -mt-14 size-24 shrink-0 overflow-hidden rounded-2xl border-4 border-background bg-card shadow-lg"
            >
                <Avatar class="size-full rounded-none">
                    <AvatarImage
                        v-if="profile.avatar_url"
                        :src="profile.avatar_url"
                        :alt="profile.name"
                    />
                    <AvatarFallback class="text-2xl font-bold">
                        {{ getInitials(profile.name) }}
                    </AvatarFallback>
                </Avatar>
            </div>
            <div class="mt-3 text-center">
                <h1 class="text-xl font-bold text-foreground">
                    {{ profile.name }}
                </h1>
                <p class="text-sm font-medium text-muted-foreground">
                    @{{ profile.username }}
                </p>
                <p
                    v-if="profile.bio"
                    class="mt-2 text-sm leading-relaxed text-muted-foreground"
                >
                    {{ profile.bio }}
                </p>
            </div>
        </div>

        <!-- Metadata Links (location, website, member since) -->
        <div
            v-if="profile.location || profile.website || profile.member_since"
            class="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 px-6 text-sm text-muted-foreground sm:justify-start"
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
</template>
