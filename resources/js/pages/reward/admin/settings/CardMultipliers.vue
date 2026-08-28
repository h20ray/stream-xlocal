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
</template>
