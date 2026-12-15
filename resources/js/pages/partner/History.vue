<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, History, Search } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

interface SongHistoryItem {
    id: number;
    title: string;
    artist: string;
    played_at: string | null;
}

interface PaginatedHistory {
    data: SongHistoryItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    history: PaginatedHistory;
    filters: {
        search?: string;
    };
}>();

const { t } = useI18n();

const search = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

watch(search, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    searchTimeout = setTimeout(() => {
        router.get('/partner/history', value ? { search: value } : {}, {
            preserveState: true,
            replace: true,
        });
    }, 300);
});

onBeforeUnmount(() => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
});

function formatPlayedAt(value: string | null): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleString();
}

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="t('partner.history.title')" />

    <div class="space-y-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight">
                    {{ t('partner.history.title') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('partner.history.subtitle') }}
                </p>
            </div>

            <div class="relative w-full sm:w-72">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    class="pl-9"
                    :placeholder="t('partner.history.search_placeholder')"
                />
            </div>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <History class="size-5 text-primary" />
                    {{ t('partner.history.card_title') }}
                </CardTitle>
                <CardDescription>
                    {{ t('partner.history.card_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="history.data.length === 0"
                    class="py-12 text-center text-sm text-muted-foreground"
                >
                    {{ t('partner.history.empty') }}
                </div>

                <template v-else>
                    <div class="rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>
                                        {{ t('partner.history.col_title') }}
                                    </TableHead>
                                    <TableHead>
                                        {{ t('partner.history.col_artist') }}
                                    </TableHead>
                                    <TableHead class="text-right">
                                        {{ t('partner.history.col_played_at') }}
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="item in history.data"
                                    :key="item.id"
                                >
                                    <TableCell class="font-medium">
                                        {{ item.title }}
                                    </TableCell>
                                    <TableCell class="text-muted-foreground">
                                        {{ item.artist }}
                                    </TableCell>
                                    <TableCell
                                        class="text-right text-sm text-muted-foreground"
                                    >
                                        {{ formatPlayedAt(item.played_at) }}
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <div
                        class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{
                                t('partner.history.pagination_summary', {
                                    from: history.from ?? 0,
                                    to: history.to ?? 0,
                                    total: history.total,
                                })
                            }}
                        </p>
                        <div class="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="!history.prev_page_url"
                                @click="goToPage(history.prev_page_url)"
                            >
                                <ChevronLeft class="size-4" />
                                {{ t('partner.history.prev') }}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="!history.next_page_url"
                                @click="goToPage(history.next_page_url)"
                            >
                                {{ t('partner.history.next') }}
                                <ChevronRight class="size-4" />
                            </Button>
                        </div>
                    </div>
                </template>
            </CardContent>
        </Card>
    </div>
</template>
