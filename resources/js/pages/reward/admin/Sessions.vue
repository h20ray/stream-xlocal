<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import SessionFilters from './sessions/SessionFilters.vue';
import SessionStatsCards from './sessions/SessionStatsCards.vue';
import SessionUsersTable from './sessions/SessionUsersTable.vue';
import type { SessionsPageProps } from './sessions/types';
import UserSessionsDialog from './sessions/UserSessionsDialog.vue';
import { useSessionMonitor } from './sessions/useSessionMonitor';

const props = defineProps<SessionsPageProps>();

const {
    search,
    statusFilter,
    isModalOpen,
    loadingUserId,
    applyFilters,
    openUserSessionsModal,
    closeModal,
} = useSessionMonitor(props);
</script>

<template>
    <Head :title="$t('rewards.admin.sessions_title')" />

    <div class="space-y-6 p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground">
                {{ $t('rewards.admin.sessions_title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('rewards.admin.sessions_desc') }}
            </p>
            <p class="mt-0.5 text-xs text-muted-foreground">
                {{ $t('rewards.admin.auto_refresh') }}
            </p>
        </div>

        <SessionStatsCards :stats="props.stats" />

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-4">
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle>{{
                            $t('rewards.admin.total_listeners')
                        }}</CardTitle>
                        <CardDescription>
                            {{ $t('rewards.admin.sessions_log_desc') }}
                        </CardDescription>
                    </div>

                    <SessionFilters
                        v-model:search="search"
                        v-model:status="statusFilter"
                        @apply="applyFilters"
                    />
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <SessionUsersTable
                    :users="props.users"
                    :loading-user-id="loadingUserId"
                    @view="openUserSessionsModal"
                />
            </CardContent>
        </Card>

        <UserSessionsDialog
            :open="isModalOpen"
            :selected-user="props.selectedUser ?? null"
            :sessions="props.selectedUserSessions ?? null"
            @close="closeModal"
        />
    </div>
</template>
