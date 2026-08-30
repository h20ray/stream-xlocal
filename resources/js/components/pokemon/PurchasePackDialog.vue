<script setup lang="ts">
import { PackageOpen, Scissors, Sparkles } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { BoosterPackData } from './BoosterPack.vue';
import PokeCoinIcon from './PokeCoinIcon.vue';

const { t } = useI18n();

defineProps<{
    open: boolean;
    pack: BoosterPackData | null;
    packCost: number;
    remainingCoins: number;
    isOpening: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'confirm'): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="border-border/80 bg-card p-5 sm:max-w-[420px]">
            <DialogHeader class="space-y-1 text-left">
                <DialogTitle
                    class="flex items-center gap-2 text-lg font-black tracking-tight"
                >
                    <PackageOpen class="size-5 text-amber-400" />
                    <span>{{ t('ptcg.purchase.title') }}</span>
                </DialogTitle>
                <DialogDescription class="text-xs text-muted-foreground">
                    {{ t('ptcg.purchase.description') }}
                </DialogDescription>
            </DialogHeader>

            <!-- Pack Summary Preview -->
            <div
                class="mt-3 flex items-center gap-4 rounded-xl border border-border/60 bg-muted/30 p-3.5"
            >
                <div
                    class="flex h-20 w-14 shrink-0 items-center justify-center"
                >
                    <img
                        :src="
                            pack?.image ||
                            '/images/webp/packs/a1-charizard.webp'
                        "
                        :alt="pack?.name"
                        class="h-full w-full object-contain drop-shadow-[0_8px_14px_rgba(0,0,0,0.6)]"
                    />
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <div
                        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ pack?.expansion_name }}
                    </div>
                    <div class="truncate text-sm font-black text-foreground">
                        {{ pack?.name }} Pack
                    </div>
                    <div
                        class="flex items-center gap-2 text-xs text-muted-foreground"
                    >
                        <span
                            class="flex items-center gap-1 font-semibold text-amber-400"
                        >
                            <Sparkles class="size-3" />
                            {{ t('ptcg.purchase.cards_inside') }}
                        </span>
                        <span>•</span>
                        <span
                            v-if="pack?.completion_pct !== undefined"
                            class="font-medium text-emerald-400"
                        >
                            {{
                                t('ptcg.purchase.set_owned', {
                                    pct: pack.completion_pct,
                                })
                            }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Coin Balance & Cost Details -->
            <div
                class="mt-3 space-y-2 rounded-xl border border-amber-500/20 bg-amber-500/5 p-3.5 text-xs"
            >
                <div class="flex items-center justify-between">
                    <span class="text-muted-foreground">{{
                        t('ptcg.purchase.pack_price')
                    }}</span>
                    <span
                        class="flex items-center gap-1 font-black text-amber-400"
                    >
                        <PokeCoinIcon size="xs" />
                        <span>{{
                            t('ptcg.purchase.pokecoins', {
                                count: packCost,
                            })
                        }}</span>
                    </span>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2"
                >
                    <span class="text-muted-foreground">{{
                        t('ptcg.purchase.balance_your')
                    }}</span>
                    <span
                        class="flex items-center gap-1 font-semibold text-foreground"
                    >
                        <PokeCoinIcon size="xs" />
                        <span>{{
                            t('ptcg.purchase.pokedex_coins', {
                                count: remainingCoins,
                            })
                        }}</span>
                    </span>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2 font-bold"
                >
                    <span class="text-muted-foreground">{{
                        t('ptcg.purchase.balance_after')
                    }}</span>
                    <span
                        class="flex items-center gap-1"
                        :class="
                            remainingCoins >= packCost
                                ? 'text-foreground'
                                : 'text-red-400'
                        "
                    >
                        <PokeCoinIcon size="xs" />
                        <span>{{
                            t('ptcg.purchase.pokedex_coins', {
                                count: Math.max(0, remainingCoins - packCost),
                            })
                        }}</span>
                    </span>
                </div>
            </div>

            <!-- Warning if insufficient coins -->
            <div
                v-if="remainingCoins < packCost"
                class="py-1 text-center text-xs font-bold text-red-400"
            >
                {{ t('ptcg.purchase.insufficient') }}
            </div>

            <DialogFooter class="mt-4 flex gap-2 sm:justify-between">
                <Button
                    variant="outline"
                    size="sm"
                    @click="emit('update:open', false)"
                    class="text-xs"
                >
                    {{ t('ptcg.purchase.cancel') }}
                </Button>
                <Button
                    size="sm"
                    class="gap-1.5 bg-gradient-to-r from-amber-500 via-yellow-400 to-amber-500 font-black text-amber-950 hover:from-amber-400 hover:to-yellow-300"
                    :disabled="remainingCoins < packCost || isOpening"
                    @click="emit('confirm')"
                >
                    <Scissors class="size-3.5" />
                    <span>{{ t('ptcg.purchase.confirm_open') }}</span>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
