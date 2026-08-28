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
    <!-- Coin Rewards & Daily Limit Card -->
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <CardTitle>{{
                $t('rewards.admin.coins_settings_title')
            }}</CardTitle>
            <CardDescription>
                {{ $t('rewards.admin.coins_settings_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-6 sm:grid-cols-2">
            <div class="space-y-2">
                <Label for="coins_per_chunk">{{
                    $t('rewards.admin.coins_per_chunk')
                }}</Label>
                <Input
                    id="coins_per_chunk"
                    v-model.number="form.coins_per_chunk"
                    type="number"
                    min="0"
                    max="100"
                />
                <p
                    v-if="form.errors.coins_per_chunk"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.coins_per_chunk }}
                </p>
            </div>

            <div class="space-y-2">
                <Label for="max_daily_listening_coins">{{
                    $t('rewards.admin.max_daily_listening_coins')
                }}</Label>
                <Input
                    id="max_daily_listening_coins"
                    v-model.number="form.max_daily_listening_coins"
                    type="number"
                    min="0"
                    max="10000"
                />
                <p class="text-xs text-muted-foreground">
                    {{ $t('rewards.admin.max_daily_listening_coins_hint') }}
                </p>
                <p
                    v-if="form.errors.max_daily_listening_coins"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.max_daily_listening_coins }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
