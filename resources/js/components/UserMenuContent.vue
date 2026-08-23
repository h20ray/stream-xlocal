<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut, Settings, Star, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { useProfile } from '@/composables/useProfile';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const page = usePage();

const isRewardPluginEnabled = computed(
    () =>
        (page.props.siteSettings as { reward_plugin_enabled?: boolean })
            ?.reward_plugin_enabled ?? false,
);

const { profile, profileUrl } = useProfile();

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block flex w-full cursor-pointer items-center"
                :href="profileUrl"
                :prefetch="profile ? true : false"
            >
                <UserRound class="mr-2 h-4 w-4" />
                {{ $t('profile.nav.my_profile') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="isRewardPluginEnabled" :as-child="true">
            <Link
                class="block flex w-full cursor-pointer items-center"
                href="/rewards"
                prefetch
            >
                <Star class="mr-2 h-4 w-4 text-amber-500" />
                {{ $t('rewards.nav.my_rewards') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block flex w-full cursor-pointer items-center"
                :href="edit()"
                prefetch
            >
                <Settings class="mr-2 h-4 w-4" />
                Settings
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            Log out
        </Link>
    </DropdownMenuItem>
</template>
