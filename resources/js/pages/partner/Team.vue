<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Shield, UserPlus } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface Manager {
    id: number;
    name: string;
    email: string;
    pivot?: {
        role: string;
    };
}

interface StationProps {
    id: number;
    name: string;
    managers?: Manager[];
}

defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('partner.nav.team')" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-white">
                    {{ t('partner.nav.team') }}
                </h2>
                <p class="text-sm text-white/50">
                    {{
                        t('partner.team.subtitle') ||
                        'Manage access permissions and team members.'
                    }}
                </p>
            </div>
            <Button
                class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-5 py-2 text-sm font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
            >
                <UserPlus class="mr-2 size-4" />
                {{ t('partner.team.invite') || 'Invite Manager' }}
            </Button>
        </div>

        <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
            <CardHeader>
                <CardTitle class="text-white">{{
                    t('partner.team.title') || 'Station Managers'
                }}</CardTitle>
                <CardDescription class="text-white/40">
                    {{
                        t('partner.team.desc') ||
                        'Users assigned to manage this station.'
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="divide-y divide-white/5">
                    <div
                        v-for="manager in station.managers"
                        :key="manager.id"
                        class="flex items-center justify-between py-4 first:pt-0 last:pb-0"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-full bg-white/10"
                            >
                                <Shield class="size-5 text-purple-400" />
                            </div>
                            <div>
                                <div class="text-sm font-medium text-white">
                                    {{ manager.name }}
                                </div>
                                <div class="text-xs text-white/40">
                                    {{ manager.email }}
                                </div>
                            </div>
                        </div>
                        <div
                            class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white capitalize"
                        >
                            {{ manager.pivot?.role || 'editor' }}
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
