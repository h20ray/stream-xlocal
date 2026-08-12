<script setup lang="ts">
import { History } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { HistoryItem } from './types';

const props = defineProps<{
    history: HistoryItem[];
}>();

const { t, te } = useI18n();

function getActivityLabel(type: string): string {
    const translationKey = `rewards.hub.activity_${type}`;

    return te(translationKey) ? t(translationKey) : type;
}
</script>

<template>
    <Card class="border-border bg-card shadow-xs">
        <CardHeader class="pb-4">
            <div class="flex items-center gap-2">
                <History class="size-5 text-muted-foreground" />
                <CardTitle>{{ $t('profile.history.title') }}</CardTitle>
            </div>
            <CardDescription>{{ $t('profile.history.desc') }}</CardDescription>
        </CardHeader>
        <CardContent class="p-0">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{{ $t('rewards.hub.col_date') }}</TableHead>
                        <TableHead>{{
                            $t('rewards.hub.col_activity')
                        }}</TableHead>
                        <TableHead>{{
                            $t('rewards.hub.col_earned')
                        }}</TableHead>
                        <TableHead>{{
                            $t('rewards.hub.col_currency')
                        }}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="item in props.history"
                        :key="item.id"
                        class="transition-colors duration-200 hover:bg-muted/50"
                    >
                        <TableCell class="text-xs text-muted-foreground">
                            {{ new Date(item.created_at).toLocaleString() }}
                        </TableCell>
                        <TableCell>
                            <Badge
                                variant="outline"
                                class="transition-all duration-300 hover:border-primary/40"
                            >
                                {{ getActivityLabel(item.type) }}
                            </Badge>
                        </TableCell>
                        <TableCell class="font-semibold text-emerald-500">
                            {{
                                $t('rewards.hub.earned_amount', {
                                    amount: item.amount,
                                })
                            }}
                        </TableCell>
                        <TableCell>
                            <Badge
                                :variant="
                                    item.currency === 'points'
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{ item.currency.toUpperCase() }}
                            </Badge>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="props.history.length === 0">
                        <TableCell
                            colspan="4"
                            class="py-12 text-center text-sm text-muted-foreground"
                        >
                            {{ $t('rewards.hub.history_empty') }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </CardContent>
    </Card>
</template>
