<script setup lang="ts">
import { Eye, Loader2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useDateFormatter } from '@/composables/useDateFormatter';
import { formatDuration } from '@/lib/duration';
import type { UserItem, UsersPaginator } from './types';

const props = defineProps<{
    users: UsersPaginator;
    loadingUserId: number | null;
}>();

const emit = defineEmits<{
    view: [user: UserItem];
}>();

const { t } = useI18n();
const { formatDateTime } = useDateFormatter();
</script>

<template>
    <div>
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{{ t('rewards.admin.col_user') }}</TableHead>
                    <TableHead>{{
                        t('rewards.admin.col_active_status')
                    }}</TableHead>
                    <TableHead>{{
                        t('rewards.admin.col_total_sessions')
                    }}</TableHead>
                    <TableHead>{{
                        t('rewards.admin.col_eligible_time')
                    }}</TableHead>
                    <TableHead>{{
                        t('rewards.admin.col_last_heartbeat')
                    }}</TableHead>
                    <TableHead class="text-right">{{
                        t('rewards.admin.col_actions')
                    }}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow
                    v-for="user in props.users.data"
                    :key="user.id"
                    class="transition-colors duration-150 hover:bg-muted/50"
                >
                    <TableCell>
                        <div>
                            <p class="text-sm font-medium text-foreground">
                                {{ user.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </div>
                    </TableCell>

                    <TableCell>
                        <Badge
                            :variant="
                                user.active_sessions_count > 0
                                    ? 'default'
                                    : 'secondary'
                            "
                            class="text-xs"
                        >
                            {{
                                user.active_sessions_count > 0
                                    ? t('rewards.admin.status_active')
                                    : t('rewards.admin.status_idle')
                            }}
                        </Badge>
                    </TableCell>

                    <TableCell class="font-semibold text-foreground">
                        {{ user.total_sessions }}
                    </TableCell>

                    <TableCell class="font-medium text-foreground">
                        {{
                            formatDuration(user.total_eligible_seconds, t, {
                                hShort: 'rewards.admin.h_short',
                                mShort: 'rewards.admin.m_short',
                            })
                        }}
                    </TableCell>

                    <TableCell class="text-xs text-muted-foreground">
                        {{
                            user.last_heartbeat_at
                                ? formatDateTime(user.last_heartbeat_at)
                                : '-'
                        }}
                    </TableCell>

                    <TableCell class="text-right">
                        <Button
                            size="sm"
                            variant="outline"
                            :disabled="props.loadingUserId === user.id"
                            @click="emit('view', user)"
                        >
                            <Loader2
                                v-if="props.loadingUserId === user.id"
                                class="mr-1.5 size-3.5 animate-spin"
                            />
                            <Eye v-else class="mr-1.5 size-3.5" />
                            {{ t('rewards.admin.view_user_sessions') }}
                        </Button>
                    </TableCell>
                </TableRow>

                <TableRow v-if="props.users.data.length === 0">
                    <TableCell
                        colspan="6"
                        class="py-12 text-center text-sm text-muted-foreground"
                    >
                        {{ t('rewards.admin.no_users') }}
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>

        <AdminTablePagination
            :links="props.users.links"
            :label="
                t('rewards.admin.listeners_count', {
                    count: props.users.total,
                })
            "
            class="border-t px-6 py-4"
        />
    </div>
</template>
