<script setup lang="ts">
import { Activity, Clock, Radio, Users } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

const props = defineProps<{
    stats: {
        active_count: number;
        total_sessions: number;
        total_users: number;
        total_eligible_hours: number;
    };
}>();

const { t } = useI18n();
</script>

<template>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>{{
                        t('rewards.admin.active_sessions')
                    }}</CardDescription>
                    <Activity class="size-4 text-emerald-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-emerald-500">
                    {{ props.stats.active_count }}
                </CardTitle>
            </CardHeader>
        </Card>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>{{
                        t('rewards.admin.total_sessions')
                    }}</CardDescription>
                    <Radio class="size-4 text-primary" />
                </div>
                <CardTitle class="text-3xl font-bold text-foreground">
                    {{ props.stats.total_sessions }}
                </CardTitle>
            </CardHeader>
        </Card>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>{{
                        t('rewards.admin.total_listeners')
                    }}</CardDescription>
                    <Users class="size-4 text-indigo-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-foreground">
                    {{ props.stats.total_users }}
                </CardTitle>
            </CardHeader>
        </Card>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-2">
                <div class="flex items-center justify-between">
                    <CardDescription>{{
                        t('rewards.admin.eligible_hours')
                    }}</CardDescription>
                    <Clock class="size-4 text-amber-500" />
                </div>
                <CardTitle class="text-3xl font-bold text-foreground">
                    {{ props.stats.total_eligible_hours
                    }}{{ t('rewards.admin.h_short') }}
                </CardTitle>
            </CardHeader>
        </Card>
    </div>
</template>
