<script setup lang="ts">
import { Check, Trophy } from '@lucide/vue';

export interface RarityProgressItem {
    tier: string;
    owned: number;
    total: number;
    color: string;
    isComplete: boolean;
}

defineProps<{
    overallPercentage: number;
    owned: number;
    total: number;
    rarityProgressList: RarityProgressItem[];
    selectedRarity: string;
}>();

const emit = defineEmits<{
    (e: 'toggle-rarity', tier: string): void;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-3 rounded-3xl border border-border bg-card/60 p-3.5 sm:p-4"
    >
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <div
                    class="flex size-7 items-center justify-center rounded-xl bg-primary/15 text-primary"
                >
                    <Trophy class="size-3.5" />
                </div>
                <div>
                    <span class="text-xs font-black text-foreground sm:text-sm">
                        {{ $t('xpet.dex.title') }}
                    </span>
                    <p class="text-[10px] font-semibold text-muted-foreground">
                        {{
                            $t('xpet.dex.overall_completion', {
                                percent: overallPercentage,
                            })
                        }}
                    </p>
                </div>
            </div>

            <!-- Owned Counter Badge -->
            <div
                class="rounded-xl border border-border/70 bg-muted/40 px-2.5 py-1 text-[11px] font-black text-foreground"
            >
                {{
                    $t('xpet.dex.owned_counter', {
                        owned,
                        total,
                    })
                }}
            </div>
        </div>

        <!-- Overall Completion Bar -->
        <div
            role="progressbar"
            :aria-valuenow="overallPercentage"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="$t('xpet.dex.title')"
            class="h-2 w-full overflow-hidden rounded-full bg-muted/60"
        >
            <div
                class="h-full rounded-full bg-gradient-to-r from-primary via-emerald-400 to-amber-400 transition-all duration-500"
                :style="{ width: `${overallPercentage}%` }"
            />
        </div>

        <!-- Per-Rarity Mini Progress Pills -->
        <div class="flex flex-wrap items-center gap-1.5">
            <button
                v-for="item in rarityProgressList"
                :key="item.tier"
                type="button"
                :aria-pressed="selectedRarity === item.tier"
                class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1 text-[10px] font-extrabold transition-all hover:scale-[1.02]"
                :class="
                    selectedRarity === item.tier
                        ? 'ring-2 ring-primary/40'
                        : 'opacity-90 hover:opacity-100'
                "
                :style="{
                    borderColor: `${item.color}45`,
                    backgroundColor: `${item.color}14`,
                    color: item.color,
                }"
                @click="emit('toggle-rarity', item.tier)"
            >
                <Check v-if="item.isComplete" class="size-2.5" />
                <span class="capitalize">{{
                    $t(`xpet.dex.rarity_${item.tier}`)
                }}</span>
                <span class="font-black text-foreground/85">
                    {{ item.owned }}/{{ item.total }}
                </span>
            </button>
        </div>
    </div>
</template>
