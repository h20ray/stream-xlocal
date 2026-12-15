<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Layers, PackageOpen } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';

const props = defineProps<{
    enabled: boolean;
    toggling: boolean;
}>();

const emit = defineEmits<{
    toggle: [value: boolean];
}>();

const isEnabled = computed({
    get: () => props.enabled,
    set: (value: boolean) => emit('toggle', value),
});
</script>

<template>
    <Card class="flex flex-col justify-between border-border bg-card shadow-xs">
        <div>
            <CardHeader
                class="flex flex-row items-start justify-between space-y-0 pb-3"
            >
                <div class="space-y-1">
                    <CardTitle
                        class="flex items-center gap-2.5 text-lg font-semibold"
                    >
                        <div
                            class="rounded-lg bg-primary/10 p-1.5 text-primary"
                        >
                            <Layers class="size-5" />
                        </div>
                        {{ $t('radio.plugins.ptcg.title') }}
                    </CardTitle>
                </div>
                <Checkbox
                    :key="isEnabled ? 'enabled' : 'disabled'"
                    v-model:checked="isEnabled"
                    :disabled="toggling"
                    class="size-5"
                />
            </CardHeader>
            <CardContent class="pb-6">
                <p class="text-xs leading-relaxed text-muted-foreground">
                    {{ $t('radio.plugins.ptcg.desc') }}
                </p>
            </CardContent>
        </div>
        <CardContent
            class="flex items-center justify-between rounded-b-xl border-t border-border/40 bg-muted/5 p-4"
        >
            <span
                class="text-[10px] font-medium tracking-wider text-muted-foreground uppercase"
            >
                {{ $t('radio.plugins.status') }}:
                <span
                    :class="
                        isEnabled ? 'text-emerald-500' : 'text-muted-foreground'
                    "
                    >{{
                        isEnabled
                            ? $t('radio.plugins.active')
                            : $t('radio.plugins.inactive')
                    }}</span
                >
            </span>
            <Button
                v-if="isEnabled"
                size="sm"
                variant="secondary"
                class="h-7 gap-1.5 text-xs"
                as-child
            >
                <Link href="/ptcg/packs">
                    <PackageOpen class="size-3" />
                    {{ $t('radio.plugins.ptcg.view') }}
                </Link>
            </Button>
        </CardContent>
    </Card>
</template>
