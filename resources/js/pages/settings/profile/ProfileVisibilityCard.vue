<script setup lang="ts">
import { Globe, Lock } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';

defineProps<{
    error?: string;
}>();

const visibility = defineModel<'private' | 'public'>({ required: true });
</script>

<template>
    <Card class="border-border bg-card shadow-sm">
        <CardHeader>
            <CardTitle class="text-base font-semibold">
                {{ $t('settings.profile.visibility_title') }}
            </CardTitle>
            <CardDescription>
                {{ $t('settings.profile.visibility_description') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="space-y-3">
            <Label id="visibility-label" class="sr-only">
                {{ $t('settings.profile.visibility_label') }}
            </Label>
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                role="radiogroup"
                aria-labelledby="visibility-label"
            >
                <div
                    role="radio"
                    :aria-checked="visibility === 'public'"
                    tabindex="0"
                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-all outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :class="[
                        visibility === 'public'
                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                            : 'border-border bg-card hover:bg-muted/50',
                    ]"
                    @click="visibility = 'public'"
                    @keydown.space.prevent="visibility = 'public'"
                    @keydown.enter.prevent="visibility = 'public'"
                >
                    <div
                        class="shrink-0 rounded-lg p-2"
                        :class="
                            visibility === 'public'
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-muted-foreground'
                        "
                    >
                        <Globe class="size-4" />
                    </div>
                    <div class="space-y-0.5">
                        <p class="text-sm font-semibold text-foreground">
                            {{ $t('settings.profile.visibility_public') }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('settings.profile.visibility_public_desc') }}
                        </p>
                    </div>
                </div>

                <div
                    role="radio"
                    :aria-checked="visibility === 'private'"
                    tabindex="0"
                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-all outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    :class="[
                        visibility === 'private'
                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                            : 'border-border bg-card hover:bg-muted/50',
                    ]"
                    @click="visibility = 'private'"
                    @keydown.space.prevent="visibility = 'private'"
                    @keydown.enter.prevent="visibility = 'private'"
                >
                    <div
                        class="shrink-0 rounded-lg p-2"
                        :class="
                            visibility === 'private'
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-muted-foreground'
                        "
                    >
                        <Lock class="size-4" />
                    </div>
                    <div class="space-y-0.5">
                        <p class="text-sm font-semibold text-foreground">
                            {{ $t('settings.profile.visibility_private') }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('settings.profile.visibility_private_desc') }}
                        </p>
                    </div>
                </div>
            </div>
            <InputError :message="error" />
        </CardContent>
    </Card>
</template>
