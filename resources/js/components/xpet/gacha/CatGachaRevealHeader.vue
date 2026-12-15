<script setup lang="ts">
import { FastForward, Sparkles, X, Zap } from '@lucide/vue';
import { DialogDescription, DialogTitle } from '@/components/ui/dialog';
import type { GachaTier } from '@/components/xpet/CatGachaDrawerCard.vue';

defineProps<{
    stageColor: string;
    isHighRarity: boolean;
    tier?: GachaTier | null;
    skipAnimation: boolean;
}>();

const emit = defineEmits<{
    (e: 'toggle-skip'): void;
    (e: 'close'): void;
}>();
</script>

<template>
    <div
        class="relative z-20 flex shrink-0 items-center justify-between border-b border-border/60 bg-card px-5 py-3.5"
    >
        <div class="flex items-center gap-2.5">
            <div
                class="flex size-8 items-center justify-center rounded-xl shadow-xs"
                :style="{
                    backgroundColor: `${stageColor}20`,
                    color: stageColor,
                }"
            >
                <Zap v-if="isHighRarity" class="size-4" />
                <Sparkles v-else class="size-4" />
            </div>
            <div>
                <DialogTitle class="text-sm font-black text-foreground">
                    {{ $t('xpet.gacha.reveal_title') }}
                </DialogTitle>
                <DialogDescription
                    class="text-[11px] font-semibold text-muted-foreground"
                >
                    {{ $t(tier?.labelKey || 'xpet.gacha.rarity_common') }}
                </DialogDescription>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <button
                type="button"
                :aria-pressed="skipAnimation"
                class="inline-flex cursor-pointer items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold transition-colors"
                :class="
                    skipAnimation
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border/70 bg-muted/40 text-muted-foreground hover:text-foreground'
                "
                @click="emit('toggle-skip')"
            >
                <FastForward class="size-3" />
                <span>{{ $t('xpet.gacha.skip_animation') }}</span>
            </button>

            <button
                type="button"
                class="cursor-pointer rounded-full p-1.5 text-muted-foreground transition-colors hover:bg-muted/50 hover:text-foreground"
                :aria-label="$t('common.actions.close')"
                @click="emit('close')"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>
