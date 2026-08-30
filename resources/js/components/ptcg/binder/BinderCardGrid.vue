<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import CardHolo from '@/components/pokemon/CardHolo.vue';
import type { PokemonCardData } from '@/components/pokemon/CardHolo.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

interface PaginatedCards {
    data: PokemonCardData[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

defineProps<{
    cards: PaginatedCards;
}>();

const emit = defineEmits<{
    inspect: [card: PokemonCardData];
    'reset-filters': [];
}>();

const { t } = useI18n();
</script>

<template>
    <div>
        <!-- Card Results Count Header -->
        <div
            class="flex items-center justify-between px-1 text-xs text-muted-foreground"
        >
            <span>{{
                t('ptcg.binder.showing_count', {
                    shown: cards.data.length,
                    total: cards.total,
                })
            }}</span>
            <span v-if="cards.last_page > 1">{{
                t('ptcg.binder.page_of', {
                    current: cards.current_page,
                    last: cards.last_page,
                })
            }}</span>
        </div>

        <!-- Card Grid (Responsive multi-column aspect ratio preserved) -->
        <div
            v-if="cards.data.length > 0"
            class="grid grid-cols-2 justify-items-center gap-3 min-[460px]:grid-cols-3 sm:grid-cols-3 sm:gap-4 md:grid-cols-4 md:gap-5 lg:grid-cols-5 xl:grid-cols-6"
        >
            <div
                v-for="card in cards.data"
                :key="card.id"
                class="flex w-full max-w-[190px] flex-col items-center"
            >
                <CardHolo
                    :card="card"
                    size="custom"
                    class="w-full"
                    :interactive="true"
                    :flipped="card.is_owned"
                    :dimmed-when-unowned="false"
                    :show-quantity="true"
                    :show-rarity-badge="card.is_owned"
                    @click="emit('inspect', card)"
                />
                <!-- Card Label Underneath -->
                <div
                    class="mt-1 flex w-full items-center justify-between px-1 text-[10px] sm:mt-1.5 sm:text-[11px]"
                >
                    <span
                        class="max-w-[100px] truncate font-bold sm:max-w-[110px]"
                        :class="
                            card.is_owned
                                ? 'text-foreground'
                                : 'text-muted-foreground/60'
                        "
                        :title="card.name"
                    >
                        {{ card.name }}
                    </span>
                    <span
                        class="font-mono text-[9px] sm:text-[10px]"
                        :class="
                            card.is_owned
                                ? 'text-muted-foreground'
                                : 'text-muted-foreground/40'
                        "
                    >
                        #{{ card.deck_builder_nr || card.id.split('-')[1] }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <Card v-else class="border-border/80 bg-card/40 backdrop-blur-md">
            <CardContent
                class="flex flex-col items-center justify-center space-y-3 p-8 text-center sm:p-12"
            >
                <div
                    class="flex h-14 w-14 items-center justify-center rounded-full bg-muted text-muted-foreground sm:h-16 sm:w-16"
                >
                    <Search class="h-7 w-7 sm:h-8 sm:w-8" />
                </div>
                <h3 class="text-base font-black text-foreground sm:text-lg">
                    {{ t('ptcg.binder.no_cards_title') }}
                </h3>
                <p class="max-w-sm text-xs text-muted-foreground">
                    {{ t('ptcg.binder.no_cards_body') }}
                </p>
                <Button
                    variant="outline"
                    size="sm"
                    class="text-xs font-bold"
                    @click="emit('reset-filters')"
                >
                    {{ t('ptcg.binder.reset_filters') }}
                </Button>
            </CardContent>
        </Card>

        <!-- Pagination Navigation (Adaptive for mobile and desktop) -->
        <div
            v-if="cards.last_page > 1"
            class="flex items-center justify-center gap-2 pt-2 sm:pt-4"
        >
            <Button
                v-if="cards.prev_page_url"
                variant="outline"
                size="sm"
                as-child
                class="h-8 text-xs font-bold"
            >
                <Link :href="cards.prev_page_url" preserve-scroll>
                    {{ t('ptcg.binder.previous') }}
                </Link>
            </Button>

            <!-- Mobile compact indicator -->
            <div
                class="flex items-center px-2 text-xs font-bold text-muted-foreground sm:hidden"
            >
                {{ cards.current_page }} / {{ cards.last_page }}
            </div>

            <!-- Desktop full page numbers -->
            <div class="hidden items-center gap-1 sm:flex">
                <template v-for="(link, idx) in cards.links" :key="idx">
                    <Button
                        v-if="link.url && !isNaN(Number(link.label))"
                        :variant="link.active ? 'default' : 'outline'"
                        size="sm"
                        as-child
                        class="h-8 w-8 p-0 text-xs font-bold"
                    >
                        <Link :href="link.url" preserve-scroll>
                            {{ link.label }}
                        </Link>
                    </Button>
                </template>
            </div>

            <Button
                v-if="cards.next_page_url"
                variant="outline"
                size="sm"
                as-child
                class="h-8 text-xs font-bold"
            >
                <Link :href="cards.next_page_url" preserve-scroll>
                    {{ t('ptcg.binder.next') }}
                </Link>
            </Button>
        </div>
    </div>
</template>
