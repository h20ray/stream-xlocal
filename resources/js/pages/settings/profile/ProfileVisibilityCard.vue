<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

defineProps<{
    error?: string;
}>();

const visibility = defineModel<'private' | 'public'>({ required: true });
</script>

<template>
    <Card class="border-border bg-card shadow-sm">
        <CardHeader>
            <CardTitle class="text-lg font-semibold">
                {{ $t('settings.profile.visibility_title') }}
            </CardTitle>
            <CardDescription>
                {{ $t('settings.profile.visibility_description') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-2">
            <Label for="profile_visibility" class="text-sm font-medium">
                {{ $t('settings.profile.visibility_label') }}
            </Label>
            <Select v-model="visibility">
                <SelectTrigger
                    id="profile_visibility"
                    class="w-full sm:max-w-xs"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="private">
                        {{ $t('settings.profile.visibility_private') }}
                    </SelectItem>
                    <SelectItem value="public">
                        {{ $t('settings.profile.visibility_public') }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="error" />
        </CardContent>
    </Card>
</template>
