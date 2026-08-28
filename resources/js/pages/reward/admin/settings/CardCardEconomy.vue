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
    <!-- Card Economy & Booster Pack Settings Card -->
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <CardTitle>{{ $t('rewards.admin.ptcg_settings_title') }}</CardTitle>
            <CardDescription>
                {{ $t('rewards.admin.ptcg_settings_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-6 sm:grid-cols-2">
            <div class="space-y-2">
                <Label for="ptcg_daily_claim_bonus">{{
                    $t('rewards.admin.ptcg_daily_claim_bonus')
                }}</Label>
                <Input
                    id="ptcg_daily_claim_bonus"
                    v-model.number="form.ptcg_daily_claim_bonus"
                    type="number"
                    min="0"
                    max="100000"
                />
                <p class="text-xs text-muted-foreground">
                    {{ $t('rewards.admin.ptcg_daily_claim_bonus_hint') }}
                </p>
                <p
                    v-if="form.errors.ptcg_daily_claim_bonus"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.ptcg_daily_claim_bonus }}
                </p>
            </div>

            <div class="space-y-2">
                <Label for="ptcg_pack_cost">{{
                    $t('rewards.admin.ptcg_pack_cost')
                }}</Label>
                <Input
                    id="ptcg_pack_cost"
                    v-model.number="form.ptcg_pack_cost"
                    type="number"
                    min="1"
                    max="100000"
                />
                <p class="text-xs text-muted-foreground">
                    {{ $t('rewards.admin.ptcg_pack_cost_hint') }}
                </p>
                <p
                    v-if="form.errors.ptcg_pack_cost"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.ptcg_pack_cost }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
