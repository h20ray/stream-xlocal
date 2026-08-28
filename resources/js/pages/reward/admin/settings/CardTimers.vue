<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const { form } = defineProps<{ form: any }>();
</script>

<template>
    <!-- Timers & Anti-Abuse Configuration Card -->
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <CardTitle>{{ $t('rewards.admin.anti_abuse_title') }}</CardTitle>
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
                <Label for="max_heartbeat_delta_seconds">{{
                    $t('rewards.admin.max_heartbeat_delta')
                }}</Label>
                <Input
                    id="max_heartbeat_delta_seconds"
                    v-model.number="form.max_heartbeat_delta_seconds"
                    type="number"
                    min="5"
                />
                <p class="text-xs text-muted-foreground">
                    {{
                        $t('rewards.admin.max_heartbeat_delta_hint', {
                            seconds: form.max_heartbeat_delta_seconds,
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

            <div class="space-y-2 sm:col-span-2">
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
</template>
