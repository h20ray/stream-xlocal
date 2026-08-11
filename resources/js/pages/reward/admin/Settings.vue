<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type SettingsProps = {
    settings: {
        points_per_minute: number;
        xp_per_minute: number;
        reward_interval_seconds: number;
        heartbeat_interval_seconds: number;
        session_expiration_seconds: number;
        min_streak_qualifying_seconds: number;
        max_daily_eligible_seconds: number;
    };
};

const props = defineProps<SettingsProps>();

const form = useForm({
    points_per_minute: props.settings.points_per_minute,
    xp_per_minute: props.settings.xp_per_minute,
    reward_interval_seconds: props.settings.reward_interval_seconds,
    heartbeat_interval_seconds: props.settings.heartbeat_interval_seconds,
    session_expiration_seconds: props.settings.session_expiration_seconds,
    min_streak_qualifying_seconds: props.settings.min_streak_qualifying_seconds,
    max_daily_eligible_seconds: props.settings.max_daily_eligible_seconds,
});

function submit(): void {
    form.post('/admin/reward/settings', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('rewards.admin.settings_title')" />

    <form @submit.prevent="submit" class="space-y-6 p-6">
        <!-- Header with Title & Top-Right Unified Action -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    {{ $t('rewards.admin.settings_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('rewards.admin.settings_desc') }}
                </p>
            </div>
            <Button type="submit" :disabled="form.processing">
                <Save class="mr-2 size-4" />
                {{ $t('radio.settings.save_settings') }}
            </Button>
        </div>

        <!-- Reward Multipliers Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader>
                <CardTitle>{{ $t('rewards.admin.settings_title') }}</CardTitle>
                <CardDescription>
                    {{ $t('rewards.admin.settings_multipliers_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-6 sm:grid-cols-2">
                <div class="space-y-2">
                    <Label for="points_per_minute">{{
                        $t('rewards.admin.points_per_minute')
                    }}</Label>
                    <Input
                        id="points_per_minute"
                        v-model.number="form.points_per_minute"
                        type="number"
                        min="0"
                        max="1000"
                    />
                    <p
                        v-if="form.errors.points_per_minute"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.points_per_minute }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="xp_per_minute">{{
                        $t('rewards.admin.xp_per_minute')
                    }}</Label>
                    <Input
                        id="xp_per_minute"
                        v-model.number="form.xp_per_minute"
                        type="number"
                        min="0"
                        max="1000"
                    />
                    <p
                        v-if="form.errors.xp_per_minute"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.xp_per_minute }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- Timers & Anti-Abuse Configuration Card -->
        <Card class="border-border bg-card shadow-xs">
            <CardHeader>
                <CardTitle>{{
                    $t('rewards.admin.anti_abuse_title')
                }}</CardTitle>
                <CardDescription>
                    {{ $t('rewards.admin.anti_abuse_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-6 sm:grid-cols-2">
                <div class="space-y-2">
                    <Label for="reward_interval_seconds">{{
                        $t('rewards.admin.reward_interval')
                    }}</Label>
                    <Input
                        id="reward_interval_seconds"
                        v-model.number="form.reward_interval_seconds"
                        type="number"
                        min="60"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('rewards.admin.reward_interval_hint', {
                                seconds: form.reward_interval_seconds,
                                minutes: Math.round(
                                    form.reward_interval_seconds / 60,
                                ),
                            })
                        }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="heartbeat_interval_seconds">{{
                        $t('rewards.admin.heartbeat_interval')
                    }}</Label>
                    <Input
                        id="heartbeat_interval_seconds"
                        v-model.number="form.heartbeat_interval_seconds"
                        type="number"
                        min="5"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('rewards.admin.heartbeat_interval_hint', {
                                seconds: form.heartbeat_interval_seconds,
                            })
                        }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="session_expiration_seconds">{{
                        $t('rewards.admin.session_expiration')
                    }}</Label>
                    <Input
                        id="session_expiration_seconds"
                        v-model.number="form.session_expiration_seconds"
                        type="number"
                        min="30"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('rewards.admin.session_expiration_hint', {
                                seconds: form.session_expiration_seconds,
                            })
                        }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="min_streak_qualifying_seconds">{{
                        $t('rewards.admin.streak_threshold')
                    }}</Label>
                    <Input
                        id="min_streak_qualifying_seconds"
                        v-model.number="form.min_streak_qualifying_seconds"
                        type="number"
                        min="60"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('rewards.admin.streak_threshold_hint', {
                                seconds: form.min_streak_qualifying_seconds,
                                minutes: Math.round(
                                    form.min_streak_qualifying_seconds / 60,
                                ),
                            })
                        }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="max_daily_eligible_seconds">{{
                        $t('rewards.admin.max_daily')
                    }}</Label>
                    <Input
                        id="max_daily_eligible_seconds"
                        v-model.number="form.max_daily_eligible_seconds"
                        type="number"
                        min="600"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t('rewards.admin.max_daily_hint', {
                                seconds: form.max_daily_eligible_seconds,
                            })
                        }}
                    </p>
                </div>
            </CardContent>
        </Card>
    </form>
</template>
