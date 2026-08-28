<script setup lang="ts">
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const { form } = defineProps<{ form: any }>();
</script>

<template>
    <!-- Peak Time (Happy Hour) Settings Card -->
    <Card class="border-border bg-card shadow-xs">
        <CardHeader>
            <CardTitle>{{ $t('rewards.admin.happy_hour_title') }}</CardTitle>
            <CardDescription>
                {{ $t('rewards.admin.happy_hour_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="space-y-6">
            <div
                class="flex items-start gap-3 rounded-lg border border-border p-4 hover:bg-muted/10"
            >
                <Checkbox
                    id="happy_hour_enabled"
                    :checked="form.happy_hour_enabled"
                    :key="
                        form.happy_hour_enabled ? 'hh-enabled' : 'hh-disabled'
                    "
                    @update:checked="
                        (checked: boolean | 'indeterminate') => {
                            form.happy_hour_enabled = checked === true;
                        }
                    "
                />
                <div class="space-y-1">
                    <Label
                        for="happy_hour_enabled"
                        class="cursor-pointer text-sm font-semibold text-foreground"
                    >
                        {{ $t('rewards.admin.happy_hour_enable') }}
                    </Label>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('rewards.admin.happy_hour_desc') }}
                    </p>
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-3">
                <div class="space-y-2">
                    <Label for="happy_hour_start">{{
                        $t('rewards.admin.happy_hour_start')
                    }}</Label>
                    <Input
                        id="happy_hour_start"
                        v-model="form.happy_hour_start"
                        type="text"
                        placeholder="19:00"
                    />
                    <p
                        v-if="form.errors.happy_hour_start"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.happy_hour_start }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="happy_hour_end">{{
                        $t('rewards.admin.happy_hour_end')
                    }}</Label>
                    <Input
                        id="happy_hour_end"
                        v-model="form.happy_hour_end"
                        type="text"
                        placeholder="22:00"
                    />
                    <p
                        v-if="form.errors.happy_hour_end"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.happy_hour_end }}
                    </p>
                </div>

                <div class="space-y-2">
                    <Label for="happy_hour_multiplier">{{
                        $t('rewards.admin.happy_hour_multiplier')
                    }}</Label>
                    <Input
                        id="happy_hour_multiplier"
                        v-model.number="form.happy_hour_multiplier"
                        type="number"
                        min="1"
                        max="10"
                    />
                    <p
                        v-if="form.errors.happy_hour_multiplier"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.happy_hour_multiplier }}
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
