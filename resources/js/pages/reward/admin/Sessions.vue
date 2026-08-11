<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type SessionItem = {
    id: string;
    user_id: number;
    user_name: string;
    station_id: number;
    station_name: string;
    status: string;
    started_at: string;
    last_heartbeat_at: string;
    ended_at: string | null;
    sequence_number: number;
    eligible_seconds: number;
    rewarded_seconds: number;
};

type SessionsProps = {
    sessions: {
        data: SessionItem[];
        links: any[];
    };
    stats: {
        active_count: number;
        total_count: number;
        total_eligible_hours: number;
    };
};

const props = defineProps<SessionsProps>();
const { t } = useI18n();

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
        default:
            return { variant: 'outline', label: status.toUpperCase() };
    }
}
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
        </div>

        <!-- Stats Overview Cards -->
        <div class="grid gap-6 sm:grid-cols-3">
            <Card class="border-border bg-card shadow-xs">
                <CardHeader class="pb-2">
                    <CardDescription>{{
                        $t('rewards.admin.active_sessions')
                    }}</CardDescription>
                    <CardTitle class="text-3xl font-bold text-emerald-500">
                        {{ props.stats.active_count }}
                    </CardTitle>
                </CardHeader>
            </Card>

            <Card class="border-border bg-card shadow-xs">
                <CardHeader class="pb-2">
                    <CardDescription>{{
                        $t('rewards.admin.total_sessions')
                    }}</CardDescription>
                    <CardTitle class="text-3xl font-bold text-foreground">
                        {{ props.stats.total_count }}
                    </CardTitle>
                </CardHeader>
            </Card>

            <Card class="border-border bg-card shadow-xs">
                <CardHeader class="pb-2">
                    <CardDescription>{{
                        $t('rewards.admin.eligible_hours')
                    }}</CardDescription>
                    <CardTitle class="text-3xl font-bold text-foreground">
                        {{ props.stats.total_eligible_hours
                        }}{{ $t('rewards.admin.h_short') }}
                    </CardTitle>
                </CardHeader>
            </Card>
        </div>

        <!-- Sessions Table Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-4">
                <CardTitle>{{ $t('rewards.admin.sessions_log') }}</CardTitle>
                <CardDescription>
                    {{ $t('rewards.admin.sessions_log_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{
                                $t('rewards.admin.col_status')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_user')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_station')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_seq')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_eligible_time')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_rewarded_time')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_last_heartbeat')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="sess in props.sessions.data"
                            :key="sess.id"
                        >
                            <TableCell>
                                <Badge
                                    :variant="
                                        getStatusBadge(sess.status).variant
                                    "
                                >
                                    {{ getStatusBadge(sess.status).label }}
                                </Badge>
                            </TableCell>
                            <TableCell class="font-medium text-foreground">
                                {{ sess.user_name }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ sess.station_name }}
                            </TableCell>
                            <TableCell class="font-mono text-xs">
                                #{{ sess.sequence_number }}
                            </TableCell>
                            <TableCell class="font-semibold text-foreground">
                                {{ Math.floor(sess.eligible_seconds / 60)
                                }}{{ $t('rewards.admin.m_short') }}
                                {{ sess.eligible_seconds % 60
                                }}{{ $t('rewards.admin.s_short') }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ Math.floor(sess.rewarded_seconds / 60)
                                }}{{ $t('rewards.admin.m_short') }}
                                {{ sess.rewarded_seconds % 60
                                }}{{ $t('rewards.admin.s_short') }}
                            </TableCell>
                            <TableCell class="text-xs text-muted-foreground">
                                {{
                                    new Date(
                                        sess.last_heartbeat_at,
                                    ).toLocaleTimeString()
                                }}
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="props.sessions.data.length === 0">
                            <TableCell
                                colspan="7"
                                class="py-12 text-center text-sm text-muted-foreground"
                            >
                                {{ $t('rewards.admin.no_sessions') }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>
</template>
