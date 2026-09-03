<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Clock,
    Layers,
    Loader2,
    PackageOpen,
    Sparkles,
} from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import type { BoosterPackData } from '@/components/pokemon/BoosterPack.vue';
import PokeCoinIcon from '@/components/pokemon/PokeCoinIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatPackName } from '@/lib/ptcg/pack';
import { ptcgRoutes } from '@/lib/ptcg/routes';

interface ExpansionData {
    id: string;
    name: string;
    release_date: string | null;
    total_cards: number;
    packs: BoosterPackData[];
}

defineProps<{
    expansions: ExpansionData[];
    selectedExpansionId: string;
    selectedPackId: string;
    currentExpansion: ExpansionData | null;
    currentPacks: BoosterPackData[];
    currentPack: BoosterPackData | null;
    remainingCoins: number;
    canClaim: boolean;
    isClaiming: boolean;
    claimSuccessMessage: string;
    secondsUntilClaim: number;
    claimProgressPct: number;
}>();

const emit = defineEmits<{
    'select-expansion': [value: unknown];
    'select-pack': [packId: string];
    'claim-daily': [event?: MouseEvent];
}>();

const { t } = useI18n();

const formatCountdown = (totalSeconds: number): string => {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const parts: string[] = [];

    if (hours > 0) {
        parts.push(`${hours}h`);
    }

    if (minutes > 0 || hours > 0) {
        parts.push(`${minutes}m`);
    }

    parts.push(`${seconds}s`);

    return parts.join(' ');
};
</script>

<template>
    <aside class="flex min-h-0 w-full flex-col lg:w-72 lg:shrink-0 xl:w-80">
        <Card
            class="flex h-full w-full flex-1 flex-col border-border/80 bg-card/60 shadow-sm backdrop-blur-md"
        >
            <CardContent
                class="flex flex-1 flex-col justify-between gap-3 p-3.5 sm:p-4 lg:p-4"
            >
                <!-- Top Group: Headers & Selection -->
                <div class="flex min-h-0 flex-1 flex-col space-y-3">
                    <!-- Title & Subtitle -->
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between lg:flex-col lg:items-start"
                    >
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-1.5">
                                <Badge
                                    variant="outline"
                                    class="border-amber-500/40 bg-amber-500/10 px-1.5 py-0 text-[9px] font-bold tracking-wider text-amber-400 uppercase"
                                >
                                    {{ t('ptcg.pack_shop.badge') }}
                                </Badge>
                                <span
                                    class="flex items-center gap-1 text-[11px] text-muted-foreground"
                                >
                                    <Sparkles
                                        class="h-2.5 w-2.5 text-amber-400"
                                    />
                                    <span>{{
                                        t('ptcg.pack_shop.card_count_title', {
                                            count:
                                                currentPack?.total_cards ?? 0,
                                        })
                                    }}</span>
                                </span>
                            </div>
                            <h1
                                class="text-lg font-black tracking-tight text-foreground sm:text-xl"
                            >
                                {{ t('ptcg.pack_shop.title') }}
                            </h1>
                        </div>

                        <!-- Quick Link to Binder -->
                        <Button
                            variant="outline"
                            size="sm"
                            as-child
                            class="h-7 gap-1.5 self-start text-[11px] font-semibold sm:self-auto lg:w-full"
                        >
                            <Link :href="ptcgRoutes.binder()">
                                <BookOpen class="h-3 w-3" />
                                <span>{{
                                    t('ptcg.pack_shop.view_binder')
                                }}</span>
                            </Link>
                        </Button>
                    </div>

                    <!-- 1. Expansion Set Combobox / Dropdown -->
                    <div class="space-y-1 border-t border-border/50 pt-2">
                        <label
                            class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >{{ t('ptcg.pack_shop.expansion_set') }}</label
                        >
                        <Select
                            :model-value="selectedExpansionId"
                            @update:model-value="
                                emit('select-expansion', $event)
                            "
                        >
                            <SelectTrigger
                                class="h-8 w-full bg-background/90 text-xs font-medium"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <Layers
                                        class="h-3.5 w-3.5 shrink-0 text-muted-foreground"
                                    />
                                    <SelectValue
                                        :placeholder="
                                            t('ptcg.pack_shop.select_expansion')
                                        "
                                    >
                                        {{
                                            currentExpansion?.name ||
                                            t('ptcg.pack_shop.select_expansion')
                                        }}
                                    </SelectValue>
                                </div>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectLabel class="text-[11px]">{{
                                        t('ptcg.pack_shop.available_expansions')
                                    }}</SelectLabel>
                                    <SelectItem
                                        v-for="exp in expansions"
                                        :key="exp.id"
                                        :value="exp.id"
                                        class="text-xs"
                                    >
                                        <div
                                            class="flex w-full items-center justify-between gap-3"
                                        >
                                            <span>{{ exp.name }}</span>
                                            <span
                                                class="text-[10px] text-muted-foreground"
                                            >
                                                {{
                                                    exp.packs.length === 1
                                                        ? t(
                                                              'ptcg.pack_shop.pack_count_singular',
                                                          )
                                                        : t(
                                                              'ptcg.pack_shop.pack_count_plural',
                                                              {
                                                                  count: exp
                                                                      .packs
                                                                      .length,
                                                              },
                                                          )
                                                }}
                                            </span>
                                        </div>
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- 2. Packs in Set List (Desktop & Mobile) -->
                    <div
                        class="flex min-h-0 flex-1 flex-col space-y-1.5 border-t border-border/50 pt-2"
                    >
                        <div class="flex items-center justify-between">
                            <label
                                class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{ t('ptcg.pack_shop.packs_in_set') }}
                            </label>
                            <span
                                class="text-[10px] font-medium text-muted-foreground"
                            >
                                {{
                                    currentPacks.length === 1
                                        ? t(
                                              'ptcg.pack_shop.pack_count_singular',
                                          )
                                        : t(
                                              'ptcg.pack_shop.pack_count_plural',
                                              {
                                                  count: currentPacks.length,
                                              },
                                          )
                                }}
                            </span>
                        </div>

                        <!-- Pack Selection List -->
                        <div
                            class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto sm:grid sm:grid-cols-2 lg:flex lg:flex-col lg:pr-0.5"
                        >
                            <button
                                v-for="p in currentPacks"
                                :key="p.id"
                                type="button"
                                class="group relative flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border p-2 text-left transition-all duration-200"
                                :class="
                                    selectedPackId === p.id
                                        ? 'border-amber-500/60 bg-amber-500/10 shadow-[0_0_10px_rgba(245,158,11,0.12)] ring-1 ring-amber-500/40'
                                        : 'border-border/60 bg-background/50 hover:border-border hover:bg-background/80'
                                "
                                @click="emit('select-pack', p.id)"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <div
                                        class="flex h-8 w-6 shrink-0 items-center justify-center overflow-hidden rounded border transition-colors"
                                        :class="
                                            selectedPackId === p.id
                                                ? 'border-amber-500/40 bg-amber-500/20'
                                                : 'border-border/40 bg-muted/40'
                                        "
                                    >
                                        <img
                                            v-if="p.image"
                                            :src="p.image"
                                            :alt="p.name"
                                            class="h-full w-full object-contain p-0.5"
                                            loading="lazy"
                                        />
                                        <PackageOpen
                                            v-else
                                            class="h-3.5 w-3.5 text-muted-foreground"
                                        />
                                    </div>
                                    <div class="truncate">
                                        <p
                                            class="truncate text-xs font-semibold"
                                            :class="
                                                selectedPackId === p.id
                                                    ? 'font-bold text-amber-400'
                                                    : 'text-foreground'
                                            "
                                        >
                                            {{ formatPackName(p.name) }}
                                        </p>
                                        <p
                                            class="text-[9px] text-muted-foreground"
                                        >
                                            {{
                                                p.total_cards
                                                    ? t(
                                                          'ptcg.pack_shop.card_count_sub',
                                                          {
                                                              count: p.total_cards,
                                                          },
                                                      )
                                                    : t(
                                                          'ptcg.pack_shop.booster_pack',
                                                      )
                                            }}
                                        </p>
                                    </div>
                                </div>

                                <span
                                    v-if="p.completion_pct !== undefined"
                                    class="shrink-0 rounded px-1.5 py-0.5 text-[9px] font-bold tabular-nums"
                                    :class="
                                        selectedPackId === p.id
                                            ? 'bg-amber-500/20 text-amber-400'
                                            : 'bg-emerald-500/10 text-emerald-400'
                                    "
                                >
                                    {{ p.completion_pct }}%
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bottom Group: User Balance & Daily Claim -->
                <div
                    class="shrink-0 space-y-2 border-t border-border/50 pt-2.5"
                >
                    <div
                        class="flex items-center justify-between rounded-lg border border-border/40 bg-background/50 px-2.5 py-1.5"
                    >
                        <span
                            class="text-[11px] font-medium text-muted-foreground"
                            >{{ t('ptcg.pack_shop.coin_balance') }}</span
                        >
                        <div
                            class="flex items-center gap-1 text-xs font-bold text-amber-400"
                        >
                            <PokeCoinIcon size="xs" />
                            <span>{{ remainingCoins }}</span>
                        </div>
                    </div>

                    <!-- Daily Claim Active Button (when available) -->
                    <div v-if="canClaim" class="flex flex-col gap-1">
                        <Button
                            class="h-8 w-full cursor-pointer gap-1.5 rounded-lg bg-gradient-to-r from-emerald-500 to-teal-400 px-3 text-xs font-black tracking-wider text-emerald-950 uppercase shadow-[0_0_12px_rgba(16,185,129,0.3)] transition-all hover:from-emerald-400 hover:to-teal-300 active:scale-95"
                            :disabled="isClaiming"
                            @click="emit('claim-daily', $event)"
                        >
                            <Loader2
                                v-if="isClaiming"
                                class="h-3.5 w-3.5 animate-spin"
                            />
                            <PokeCoinIcon v-else size="xs" />
                            <span>{{
                                isClaiming
                                    ? t('ptcg.pack_shop.claiming')
                                    : t('ptcg.claim_daily')
                            }}</span>
                        </Button>
                    </div>

                    <!-- Daily Claim Progress UI (Cooldown state) -->
                    <div
                        v-else
                        class="space-y-1.5 rounded-lg border border-border/40 bg-background/50 p-2"
                    >
                        <div class="flex items-center justify-between">
                            <div
                                class="flex items-center gap-1.5 text-[10px] font-semibold text-muted-foreground"
                            >
                                <Clock class="h-3 w-3 text-amber-400" />
                                <span>{{ t('ptcg.next_daily_claim') }}</span>
                            </div>
                            <span
                                class="font-mono text-[10px] font-bold text-amber-400 tabular-nums"
                            >
                                {{ formatCountdown(secondsUntilClaim) }}
                            </span>
                        </div>

                        <!-- Progress Bar Track -->
                        <div
                            class="relative h-1.5 w-full overflow-hidden rounded-full bg-muted/80"
                        >
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-amber-500 via-yellow-400 to-emerald-400 shadow-[0_0_8px_rgba(245,158,11,0.3)] transition-all duration-500 ease-out"
                                :style="{ width: `${claimProgressPct}%` }"
                            ></div>
                        </div>

                        <div
                            class="flex items-center justify-between text-[9px] text-muted-foreground"
                        >
                            <span>{{ t('ptcg.pack_shop.daily_coins') }}</span>
                            <span
                                class="font-semibold text-foreground/80 tabular-nums"
                                >{{ claimProgressPct }}%</span
                            >
                        </div>

                        <!-- Success Message Banner -->
                        <div
                            v-if="claimSuccessMessage"
                            class="animate-fade-in pt-0.5 text-center text-[10px] font-bold text-emerald-400"
                        >
                            {{ claimSuccessMessage }}
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </aside>
</template>
