<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    form: any;
}>();
</script>

<template>
    <div class="space-y-4">
        <Card class="border-border bg-card">
            <CardHeader class="border-b border-border">
                <CardTitle>{{ $t('radio.stations.seo_settings') }}</CardTitle>
                <CardDescription>{{
                    $t('radio.stations.seo_settings_desc')
                }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="space-y-2">
                    <Label for="custom-slug">{{
                        $t('partner.seo.custom_slug')
                    }}</Label>
                    <div class="flex items-center gap-2">
                        <span class="select-none text-sm text-muted-foreground"
                            >https://radio.xlocal.id/</span
                        >
                        <Input
                            id="custom-slug"
                            v-model="form.custom_slug"
                            placeholder="e.g. redsoul"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ $t('partner.seo.custom_slug_hint') }}
                    </p>
                    <InputError :message="form.errors.custom_slug" />
                </div>
                <div class="space-y-2">
                    <Label for="seo-title">{{
                        $t('radio.stations.seo.title')
                    }}</Label>
                    <Input id="seo-title" v-model="form.seo_title" />
                </div>
                <div class="space-y-2">
                    <Label for="seo-desc">{{
                        $t('radio.stations.seo.description')
                    }}</Label>
                    <textarea
                        id="seo-desc"
                        v-model="form.seo_description"
                        rows="4"
                        class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    ></textarea>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
