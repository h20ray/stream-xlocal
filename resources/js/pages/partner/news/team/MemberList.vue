<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    destroy as destroyMember,
    update as updateMember,
} from '@/routes/partner/news/team';

export interface TeamMember {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    is_station_owner: boolean;
}

const props = defineProps<{
    stationId: number;
    members: TeamMember[];
    roles: { value: string; label: string }[];
    assignableRoles: string[];
}>();

const { t } = useI18n();
const page = usePage();

const currentUserId = computed(
    () => (page.props.auth?.user as { id?: number } | null)?.id ?? null,
);

const roleOptions = computed(() =>
    props.roles.filter((role) => props.assignableRoles.includes(role.value)),
);

function canChange(member: TeamMember): boolean {
    return !member.is_station_owner && member.id !== currentUserId.value;
}

function changeRole(member: TeamMember, event: Event): void {
    const role = (event.target as HTMLSelectElement).value;

    router.put(
        updateMember.url({ newsStation: props.stationId, member: member.id }),
        { role },
        { preserveScroll: true },
    );
}

function revoke(member: TeamMember): void {
    if (
        !window.confirm(
            t('news_admin.team.confirm_revoke', { name: member.name }),
        )
    ) {
        return;
    }

    router.delete(
        destroyMember.url({ newsStation: props.stationId, member: member.id }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="overflow-hidden rounded-md border border-white/15">
        <h3
            class="border-b border-white/10 bg-white/5 px-4 py-3 text-lg font-semibold text-white"
        >
            {{ $t('news_admin.team.members') }}
        </h3>
        <ul class="divide-y divide-white/10">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <p class="font-semibold text-white">
                        {{ member.name }}
                        <span
                            v-if="member.id === currentUserId"
                            class="font-normal text-white/60"
                            >{{ $t('news_admin.team.you') }}</span
                        >
                    </p>
                    <p class="text-sm break-all text-white/60">
                        {{ member.email }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <template v-if="canChange(member)">
                        <label
                            :for="`news-role-${member.id}`"
                            class="sr-only"
                            >{{ $t('news_admin.team.change_role') }}</label
                        >
                        <select
                            :id="`news-role-${member.id}`"
                            class="h-11 rounded border border-white/20 bg-white px-2 text-base text-gray-900"
                            :value="member.role"
                            @change="changeRole(member, $event)"
                        >
                            <option
                                v-if="!assignableRoles.includes(member.role)"
                                :value="member.role"
                            >
                                {{ member.role_label }}
                            </option>
                            <option
                                v-for="role in roleOptions"
                                :key="role.value"
                                :value="role.value"
                            >
                                {{ role.label }}
                            </option>
                        </select>
                        <button
                            type="button"
                            class="min-h-11 rounded border border-red-400/50 px-3 text-base text-red-200 hover:bg-red-500/20"
                            @click="revoke(member)"
                        >
                            {{ $t('news_admin.team.revoke') }}
                        </button>
                    </template>
                    <span
                        v-else
                        class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-white"
                    >
                        {{ member.role_label }}
                        <template v-if="member.is_station_owner">
                            · {{ $t('news_admin.team.station_owner') }}
                        </template>
                    </span>
                </div>
            </li>
        </ul>
    </div>
</template>
