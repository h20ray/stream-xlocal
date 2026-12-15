<script setup lang="ts">
import { Coins, Loader2, Recycle } from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    totalCount: number;
    totalCoins: number;
    isSelling: boolean;
}>();

const emit = defineEmits<{
    (e: 'sell-all'): void;
}>();
</script>

<template>
    <div
        v-if="totalCount > 0"
        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-500/35 bg-gradient-to-r from-amber-500/12 via-amber-400/8 to-violet-500/10 px-4 py-3 shadow-xs"
    >
        <div class="flex items-center gap-2.5">
            <div
                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400"
            >
                <Recycle class="size-4.5" />
            </div>
            <div>
                <p class="text-xs font-black text-foreground">
                    {{
                        $t('xpet.gacha.duplicate_vault_title', {
                            count: totalCount,
                        })
                    }}
                </p>
                <p class="text-[11px] font-medium text-muted-foreground">
                    {{ $t('xpet.gacha.duplicate_vault_desc') }}
                </p>
            </div>
        </div>

        <Button
            type="button"
            size="sm"
            :disabled="isSelling"
            class="h-9 gap-1.5 rounded-xl bg-amber-500 px-3.5 text-xs font-black text-white shadow-sm hover:bg-amber-600 active:scale-95"
            @click="emit('sell-all')"
        >
            <Loader2 v-if="isSelling" class="size-3.5 animate-spin" />
            <Coins v-else class="size-3.5" />
            <span>
                {{
                    $t('xpet.gacha.recycle_all_btn', {
                        coins: totalCoins,
                    })
                }}
            </span>
        </Button>
    </div>
</template>
