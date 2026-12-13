<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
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

const memberToRevoke = ref<TeamMember | null>(null);

function revoke(member: TeamMember): void {
    memberToRevoke.value = null;

    router.delete(
        destroyMember.url({ newsStation: props.stationId, member: member.id }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <div
        class="overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm"
    >
        <h3 class="border-b bg-muted/50 px-4 py-3 text-base font-semibold">
            {{ $t('news_admin.team.members') }}
        </h3>
        <ul class="divide-y">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0">
                    <p class="text-sm font-semibold">
                        {{ member.name }}
                        <span
                            v-if="member.id === currentUserId"
                            class="font-normal text-muted-foreground"
                            >{{ $t('news_admin.team.you') }}</span
                        >
                    </p>
                    <p class="text-sm break-all text-muted-foreground">
                        {{ member.email }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <template v-if="canChange(member)">
                        <Label
                            :for="`news-role-${member.id}`"
                            class="sr-only"
                            >{{ $t('news_admin.team.change_role') }}</Label
                        >
                        <select
                            :id="`news-role-${member.id}`"
                            class="rounded-md border border-input bg-background px-3 text-sm text-foreground shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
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
                        <Button
                            type="button"
                            variant="outline"
                            class="text-destructive hover:text-destructive"
                            @click="memberToRevoke = member"
                        >
                            {{ $t('news_admin.team.revoke') }}
                        </Button>
                    </template>
                    <Badge
                        v-else
                        variant="secondary"
                        class="rounded-full px-3 py-1 text-sm font-semibold"
                    >
                        {{ member.role_label }}
                        <template v-if="member.is_station_owner">
                            · {{ $t('news_admin.team.station_owner') }}
                        </template>
                    </Badge>
                </div>
            </li>
        </ul>
    </div>
    <ConfirmDialog
        :open="memberToRevoke !== null"
        :title="t('news_admin.team.revoke')"
        :description="
            memberToRevoke
                ? t('news_admin.team.confirm_revoke', {
                      name: memberToRevoke.name,
                  })
                : undefined
        "
        :confirm-label="t('news_admin.team.revoke')"
        @update:open="(open) => !open && (memberToRevoke = null)"
        @confirm="memberToRevoke && revoke(memberToRevoke)"
    />
</template>
