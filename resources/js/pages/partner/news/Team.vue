<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import InviteMemberForm from './team/InviteMemberForm.vue';
import MemberList from './team/MemberList.vue';
import type { TeamMember } from './team/MemberList.vue';
import type { NewsStation, NewsViewer } from './types';

defineProps<{
    station: NewsStation;
    viewer: NewsViewer;
    members: TeamMember[];
    roles: { value: string; label: string }[];
    assignableRoles: string[];
    registerUrl: string;
}>();

const roleKeys = ['owner', 'editor', 'author', 'contributor'];
</script>

<template>
    <Head :title="$t('news_admin.team.title')" />

    <div class="space-y-5">
        <div>
            <h2 class="text-2xl font-bold text-white">
                {{ $t('news_admin.team.title') }}
            </h2>
            <p class="text-base text-white/60">
                {{ $t('news_admin.team.subtitle') }}
            </p>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-6">
                <InviteMemberForm
                    :station-id="station.id"
                    :roles="roles"
                    :assignable-roles="assignableRoles"
                    :register-url="registerUrl"
                />
                <MemberList
                    :station-id="station.id"
                    :members="members"
                    :roles="roles"
                    :assignable-roles="assignableRoles"
                />
            </div>

            <aside
                class="h-fit space-y-3 rounded-md border border-white/15 bg-gray-900 p-5"
            >
                <h3 class="text-lg font-semibold text-white">
                    {{ $t('news_admin.team.roles_title') }}
                </h3>
                <dl class="space-y-3 text-base">
                    <div v-for="key in roleKeys" :key="key">
                        <dt class="font-semibold text-white">
                            {{
                                roles.find((role) => role.value === key)
                                    ?.label ?? key
                            }}
                        </dt>
                        <dd class="text-white/70">
                            {{ $t(`news_admin.team.role_desc.${key}`) }}
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </div>
</template>
