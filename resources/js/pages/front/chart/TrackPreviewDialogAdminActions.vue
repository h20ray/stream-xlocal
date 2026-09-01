<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink, EyeOff, Megaphone, ShieldAlert } from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    track: {
        title: string;
        artist: string;
    };
    isReclassifying: boolean;
}>();

defineEmits<{
    reclassify: [newType: string];
}>();
</script>

<template>
    <div
        class="space-y-2.5 rounded-xl border border-primary/20 bg-primary/5 p-3 dark:bg-primary/10"
    >
        <div class="flex items-center justify-between">
            <div
                class="flex items-center gap-1.5 text-xs font-semibold text-primary"
            >
                <ShieldAlert class="size-3.5" />
                <span>{{ $t('front.chart.admin_actions') }}</span>
            </div>
            <Link
                :href="`/admin/radio/analytics?search=${encodeURIComponent(track.title)}`"
                class="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground transition-colors hover:text-foreground hover:underline"
            >
                <ExternalLink class="size-3" />
                {{ $t('front.chart.view_in_analytics') }}
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="h-8 justify-start px-2.5 text-xs font-medium transition-colors hover:border-amber-500/50 hover:bg-amber-500/10 hover:text-amber-600 dark:hover:text-amber-400"
                :disabled="isReclassifying"
                @click="$emit('reclassify', 'ad_spot')"
            >
                <Megaphone class="mr-1.5 size-3.5 shrink-0 text-amber-500" />
                <span class="truncate">{{ $t('front.chart.mark_as_ad') }}</span>
            </Button>

            <Button
                type="button"
                variant="outline"
                size="sm"
                class="h-8 justify-start px-2.5 text-xs font-medium transition-colors hover:border-rose-500/50 hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400"
                :disabled="isReclassifying"
                @click="$emit('reclassify', 'promo')"
            >
                <EyeOff class="mr-1.5 size-3.5 shrink-0 text-rose-500" />
                <span class="truncate">{{
                    $t('front.chart.exclude_track')
                }}</span>
            </Button>
        </div>
    </div>
</template>
