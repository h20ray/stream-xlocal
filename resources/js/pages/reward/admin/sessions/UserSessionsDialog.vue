<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import type { SelectedUser, SessionsPaginator } from './types';

const props = defineProps<{
    open: boolean;
    selectedUser: SelectedUser | null;
    sessions: SessionsPaginator | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t } = useI18n();
const { formatDateTime } = useDateFormatter();

function onOpenChange(open: boolean) {
    if (!open) {
        emit('close');
    }
}

function getStatusBadge(status: string): {
    variant: 'default' | 'secondary' | 'outline' | 'destructive';
    label: string;
} {
    switch (status) {
        case 'active':
            return {
                variant: 'default',
                label: t('rewards.admin.status_active'),
            };
        case 'paused':
            return {
                variant: 'secondary',
                label: t('rewards.admin.status_paused'),
            };
        case 'completed':
            return {
                variant: 'outline',
                label: t('rewards.admin.status_completed'),
            };
        case 'expired':
            return {
                variant: 'destructive',
                label: t('rewards.admin.status_expired'),
            };
        case 'invalid':
            return {
                variant: 'outline',
                label: t('rewards.admin.status_invalid'),
            };
        default:
            return { variant: 'outline', label: status.toUpperCase() };
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="onOpenChange">
        <DialogContent
            class="flex h-[85vh] max-h-[90vh] w-full flex-col gap-0 overflow-hidden p-0 sm:max-w-5xl md:max-w-6xl"
        >
            <div
                class="sticky top-0 z-20 flex shrink-0 items-center justify-between border-b border-border bg-background/95 px-6 py-4 backdrop-blur-sm"
            >
                <DialogHeader class="space-y-1 text-left">
                    <div class="flex items-center gap-2">
                        <DialogTitle
                            class="text-xl font-bold tracking-tight text-foreground"
                        >
                            {{
                                t('rewards.admin.user_sessions_modal_title', {
                                    name: props.selectedUser?.name ?? '',
                                })
                            }}
                        </DialogTitle>
                        <Badge variant="outline" class="font-mono text-xs">
                            {{
                                t('rewards.admin.user_id_label', {
                                    id: props.selectedUser?.id ?? '',
                                })
                            }}
                        </Badge>
                    </div>
                    <DialogDescription class="text-xs text-muted-foreground">
                        {{
                            t('rewards.admin.user_sessions_modal_desc', {
                                email: props.selectedUser?.email ?? '',
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="mr-8 flex items-center gap-3">
                    <Badge
                        variant="secondary"
                        class="px-3 py-1 text-xs font-semibold"
                    >
                        {{ props.selectedUser?.total_sessions ?? 0 }}
                        {{ t('rewards.admin.total_sessions') }}
                    </Badge>
                    <span
                        v-if="props.sessions && props.sessions.last_page > 1"
                        class="text-xs text-muted-foreground"
                    >
                        {{
                            t('rewards.admin.sessions_page_of', {
                                current: props.sessions.current_page,
                                last: props.sessions.last_page,
                            })
                        }}
                    </span>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-6">
                <Table>
                    <TableHeader
                        class="sticky top-0 z-10 bg-muted/90 backdrop-blur-sm"
                    >
                        <TableRow>
                            <TableHead>{{
                                t('rewards.admin.col_status')
                            }}</TableHead>
                            <TableHead>{{
                                t('rewards.admin.col_station')
                            }}</TableHead>
                            <TableHead>{{
                                t('rewards.admin.col_seq')
                            }}</TableHead>
                            <TableHead>{{
                                t('rewards.admin.col_eligible_time')
                            }}</TableHead>
                            <TableHead>{{
                                t('rewards.admin.col_rewarded_time')
                            }}</TableHead>
                            <TableHead>{{
                                t('rewards.admin.col_last_heartbeat')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="session in props.sessions?.data ?? []"
                            :key="session.id"
                            class="transition-colors hover:bg-muted/40"
                        >
                            <TableCell>
                                <Badge
                                    :variant="
                                        getStatusBadge(session.status).variant
                                    "
                                >
                                    {{ getStatusBadge(session.status).label }}
                                </Badge>
                            </TableCell>
                            <TableCell class="font-medium text-foreground">
                                {{ session.station_name }}
                            </TableCell>
                            <TableCell class="font-mono text-xs">
                                #{{ session.sequence_number }}
                            </TableCell>
                            <TableCell class="font-semibold text-foreground">
                                {{
                                    formatDuration(
                                        session.eligible_seconds,
                                        t,
                                        {
                                            hShort: 'rewards.admin.h_short',
                                            mShort: 'rewards.admin.m_short',
                                        },
                                    )
                                }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{
                                    formatDuration(
                                        session.rewarded_seconds,
                                        t,
                                        {
                                            hShort: 'rewards.admin.h_short',
                                            mShort: 'rewards.admin.m_short',
                                        },
                                    )
                                }}
                            </TableCell>
                            <TableCell class="text-xs text-muted-foreground">
                                {{ formatDateTime(session.last_heartbeat_at) }}
                            </TableCell>
                        </TableRow>

                        <TableRow
                            v-if="
                                !props.sessions ||
                                props.sessions.data.length === 0
                            "
                        >
                            <TableCell
                                colspan="6"
                                class="py-12 text-center text-sm text-muted-foreground"
                            >
                                {{ t('rewards.admin.no_sessions') }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div
                class="sticky bottom-0 z-20 flex shrink-0 items-center justify-between border-t border-border bg-background/95 px-6 py-3 backdrop-blur-sm"
            >
                <div
                    v-if="props.sessions && props.sessions.links.length > 3"
                    class="flex items-center gap-1"
                >
                    <template
                        v-for="(link, index) in props.sessions.links"
                        :key="index"
                    >
                        <Button
                            v-if="link.url"
                            as-child
                            size="sm"
                            :variant="link.active ? 'default' : 'outline'"
                            class="h-8 min-w-8 px-2.5 text-xs"
                        >
                            <Link :href="link.url">
                                <span v-html="link.label" />
                            </Link>
                        </Button>
                        <span
                            v-else
                            class="flex h-8 min-w-8 items-center justify-center px-2.5 text-xs text-muted-foreground opacity-50"
                            v-html="link.label"
                        />
                    </template>
                </div>

                <div class="ml-auto">
                    <Button variant="outline" size="sm" @click="emit('close')">
                        {{ t('rewards.admin.close') }}
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
