<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { update as updateNewsroom } from '@/routes/admin/news/stations/newsroom';

/**
 * Pro control: newsroom on/off + public path for a premium station.
 * Saved on its own (NewsroomSettings::save), separate from the station form.
 */
const props = defineProps<{
    stationId: number;
    isPremium: boolean;
    settings: { enabled?: boolean; path?: string } | null | undefined;
    /** custom_slug (Pro alias) or slug: first segment of the public URL. */
    alias: string;
}>();

const form = useForm({
    enabled: props.settings?.enabled ?? false,
    path: props.settings?.path ?? 'berita',
});

const previewUrl = computed(() => `/${props.alias}/${form.path || 'berita'}`);

function submit(): void {
    form.put(updateNewsroom.url(props.stationId), { preserveScroll: true });
}
</script>

<template>
    <Card class="border-border bg-card">
        <CardHeader class="border-b border-border">
            <CardTitle>{{ $t('news_admin.admin_panel.title') }}</CardTitle>
            <CardDescription>{{
                $t('news_admin.admin_panel.description')
            }}</CardDescription>
        </CardHeader>
        <CardContent class="space-y-4 pt-4">
            <p v-if="!isPremium" class="text-sm text-muted-foreground">
                {{ $t('news_admin.admin_panel.premium_only') }}
            </p>
            <form v-else class="space-y-4" @submit.prevent="submit">
                <div class="flex items-center gap-3">
                    <input
                        id="newsroom-enabled"
                        v-model="form.enabled"
                        type="checkbox"
                        class="size-5 accent-primary"
                    />
                    <Label for="newsroom-enabled" class="cursor-pointer">{{
                        $t('news_admin.admin_panel.enabled')
                    }}</Label>
                </div>
                <InputError :message="form.errors.enabled" />
                <div class="grid gap-2">
                    <Label for="newsroom-path">{{
                        $t('news_admin.admin_panel.path')
                    }}</Label>
                    <Input
                        id="newsroom-path"
                        v-model="form.path"
                        maxlength="40"
                        :placeholder="
                            $t('news_admin.admin_panel.path_placeholder')
                        "
                    />
                    <p class="text-xs text-muted-foreground">
                        {{ $t('news_admin.admin_panel.path_hint') }}
                    </p>
                    <p class="text-xs break-all text-muted-foreground">
                        {{
                            $t('news_admin.admin_panel.preview_url', {
                                url: previewUrl,
                            })
                        }}
                    </p>
                    <InputError :message="form.errors.path" />
                </div>
                <Button type="submit" :disabled="form.processing">
                    {{ $t('news_admin.admin_panel.save') }}
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
