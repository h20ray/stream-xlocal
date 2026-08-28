<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { PlusCircle } from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type EventItem = {
    id: string;
    user_id: number;
    user_name: string;
    user_email: string;
    type: string;
    amount: number;
    currency: string;
    source: string;
    reference_id: string;
    created_at: string;
};

type UserOption = {
    id: number;
    name: string;
    email: string;
};

type LedgerProps = {
    events: {
        data: EventItem[];
        links: any[];
    };
    users: UserOption[];
};

const props = defineProps<LedgerProps>();
const isModalOpen = ref(false);

const adjustForm = useForm({
    user_id: props.users[0]?.id ?? 1,
    currency: 'points',
    amount: 100,
    reason: '',
});

function submitAdjustment(): void {
    adjustForm.post('/admin/reward/ledger/adjust', {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
            adjustForm.reset('reason');
        },
    });
}
</script>

<template>
    <Head :title="$t('rewards.admin.ledger_title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    {{ $t('rewards.admin.ledger_title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('rewards.admin.ledger_desc') }}
                </p>
            </div>
            <Button @click="isModalOpen = true">
                <PlusCircle class="mr-2 size-4" />
                {{ $t('rewards.admin.adjust') }}
            </Button>
        </div>

        <Card class="border-border bg-card shadow-xs">
            <CardHeader class="pb-4">
                <CardTitle>{{
                    $t('rewards.admin.system_transactions')
                }}</CardTitle>
                <CardDescription>
                    {{ $t('rewards.admin.ledger_audit_desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{{
                                $t('rewards.admin.col_timestamp')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_user')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_type')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_amount')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_currency')
                            }}</TableHead>
                            <TableHead>{{
                                $t('rewards.admin.col_reference')
                            }}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="evt in props.events.data"
                            :key="evt.id"
                        >
                            <TableCell class="text-xs text-muted-foreground">
                                {{ new Date(evt.created_at).toLocaleString() }}
                            </TableCell>
                            <TableCell>
                                <div class="font-medium text-foreground">
                                    {{ evt.user_name }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ evt.user_email }}
                                </div>
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ evt.type }}</Badge>
                            </TableCell>
                            <TableCell
                                class="font-semibold"
                                :class="
                                    evt.amount >= 0
                                        ? 'text-emerald-500'
                                        : 'text-rose-500'
                                "
                            >
                                {{
                                    evt.amount >= 0
                                        ? $t('rewards.hub.earned_amount', {
                                              amount: evt.amount,
                                          })
                                        : evt.amount
                                }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="
                                        evt.currency === 'points'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{ evt.currency.toUpperCase() }}
                                </Badge>
                            </TableCell>
                            <TableCell
                                class="font-mono text-xs text-muted-foreground"
                            >
                                {{ evt.reference_id }}
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="props.events.data.length === 0">
                            <TableCell
                                colspan="6"
                                class="py-12 text-center text-sm text-muted-foreground"
                            >
                                {{ $t('rewards.admin.no_events') }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>

    <!-- Admin Adjustment Modal -->
    <Dialog v-model:open="isModalOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ $t('rewards.admin.adjust') }}</DialogTitle>
                <DialogDescription>
                    {{ $t('rewards.admin.adjust_desc') }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 py-2">
                <div class="space-y-2">
                    <Label>{{ $t('rewards.admin.adjust_user') }}</Label>
                    <Select v-model="adjustForm.user_id">
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="$t('rewards.admin.adjust_user')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="u in props.users"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.name }} ({{ u.email }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-2">
                    <Label>{{ $t('rewards.admin.adjust_currency') }}</Label>
                    <Select v-model="adjustForm.currency">
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="
                                    $t('rewards.admin.select_currency')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="points">{{
                                $t('rewards.admin.currency_points')
                            }}</SelectItem>
                            <SelectItem value="xp">{{
                                $t('rewards.admin.currency_xp')
                            }}</SelectItem>
                            <SelectItem value="coins">{{
                                $t('rewards.admin.currency_coins')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="space-y-2">
                    <Label>{{ $t('rewards.admin.adjust_amount') }}</Label>
                    <Input
                        v-model.number="adjustForm.amount"
                        type="number"
                        :placeholder="
                            $t('rewards.admin.adjust_amount_placeholder')
                        "
                    />
                </div>

                <div class="space-y-2">
                    <Label>{{ $t('rewards.admin.adjust_reason') }}</Label>
                    <Input
                        v-model="adjustForm.reason"
                        :placeholder="
                            $t('rewards.admin.adjust_reason_placeholder')
                        "
                    />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="isModalOpen = false">
                    {{ $t('rewards.admin.cancel') }}
                </Button>
                <Button
                    :disabled="adjustForm.processing || !adjustForm.reason"
                    @click="submitAdjustment"
                >
                    {{ $t('rewards.admin.submit_adjustment') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
