<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Archive, Mail, MailOpen, MoreHorizontal, Radio, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
import {
    index as inquiriesIndex,
    status as updateStatus,
} from '@/routes/admin/inquiries';

interface InquiryItem {
    id: number;
    type: string;
    status: string;
    name: string;
    email: string;
    station_name: string | null;
    message: string;
    created_at: string | null;
    user: { name: string } | null;
}

interface Props {
    inquiries: {
        data: InquiryItem[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        type: string;
        status: string;
    };
    counts: {
        new: number;
    };
}

const props = defineProps<Props>();
const { t } = useI18n();

const selectedType = ref(props.filters.type || 'all');
const selectedStatus = ref(props.filters.status || 'all');
const viewedInquiry = ref<InquiryItem | null>(null);

const applyFilters = () => {
    router.get(
        inquiriesIndex.url(),
        {
            type: selectedType.value === 'all' ? undefined : selectedType.value,
            status:
                selectedStatus.value === 'all'
                    ? undefined
                    : selectedStatus.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

watch([selectedType, selectedStatus], applyFilters);

const hasActiveFilters = computed(
    () => selectedType.value !== 'all' || selectedStatus.value !== 'all',
);

const clearFilters = () => {
    selectedType.value = 'all';
    selectedStatus.value = 'all';
    applyFilters();
};

const changeStatus = (inquiry: InquiryItem, status: string) => {
    router.patch(
        updateStatus.url({ inquiry: inquiry.id }),
        { status },
        { preserveScroll: true },
    );
};

const openInquiry = (inquiry: InquiryItem) => {
    viewedInquiry.value = inquiry;

    if (inquiry.status === 'new') {
        changeStatus(inquiry, 'read');
    }
};

const getStatusVariant = (status: string) => {
    switch (status) {
        case 'new':
            return 'default';
        case 'read':
            return 'secondary';
        default:
            return 'outline';
    }
};

const formatDate = (dateStr: string | null) => {
    if (!dateStr) {
        return '-';
    }

    return new Date(dateStr).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <div>
        <Head :title="t('inquiries.title')" />

        <div class="space-y-6 p-6">
            <AdminPageHeader
                :title="t('inquiries.title')"
                :description="t('inquiries.description')"
            >
                <template #title-extra>
                    <Badge v-if="counts.new > 0" class="tabular-nums">
                        {{ counts.new }} {{ t('inquiries.new_count') }}
                    </Badge>
                </template>
            </AdminPageHeader>

            <!-- Filters -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="w-full sm:w-44">
                    <Select v-model="selectedType">
                        <SelectTrigger class="w-full">
                            <SelectValue
                                :placeholder="t('inquiries.all_types')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{{
                                t('inquiries.all_types')
                            }}</SelectItem>
                            <SelectItem value="contact">{{
                                t('inquiries.type_contact')
                            }}</SelectItem>
                            <SelectItem value="pro_request">{{
                                t('inquiries.type_pro')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="w-full sm:w-44">
                    <Select v-model="selectedStatus">
                        <SelectTrigger class="w-full">
                            <SelectValue
                                :placeholder="t('inquiries.all_statuses')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{{
                                t('inquiries.all_statuses')
                            }}</SelectItem>
                            <SelectItem value="new">{{
                                t('inquiries.status_new')
                            }}</SelectItem>
                            <SelectItem value="read">{{
                                t('inquiries.status_read')
                            }}</SelectItem>
                            <SelectItem value="archived">{{
                                t('inquiries.status_archived')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <Button
                    v-if="hasActiveFilters"
                    variant="ghost"
                    size="sm"
                    class="h-9 px-3 text-xs"
                    @click="clearFilters"
                >
                    <X class="mr-1.5 size-3.5" />
                    {{ t('users.clear_filters') }}
                </Button>
            </div>

            <!-- Table -->
            <Card>
                <CardContent class="pt-6">
                    <div class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{{
                                        t('inquiries.column_from')
                                    }}</TableHead>
                                    <TableHead>{{
                                        t('inquiries.column_type')
                                    }}</TableHead>
                                    <TableHead>{{
                                        t('inquiries.column_message')
                                    }}</TableHead>
                                    <TableHead>{{
                                        t('inquiries.column_status')
                                    }}</TableHead>
                                    <TableHead>{{
                                        t('inquiries.column_date')
                                    }}</TableHead>
                                    <TableHead class="w-12" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-if="inquiries.data.length === 0">
                                    <TableCell
                                        colspan="6"
                                        class="py-10 text-center text-muted-foreground"
                                    >
                                        {{ t('inquiries.empty') }}
                                    </TableCell>
                                </TableRow>
                                <TableRow
                                    v-for="inquiry in inquiries.data"
                                    :key="inquiry.id"
                                    class="cursor-pointer"
                                    @click="openInquiry(inquiry)"
                                >
                                    <TableCell>
                                        <div class="flex items-center gap-2">
                                            <component
                                                :is="
                                                    inquiry.status === 'new'
                                                        ? Mail
                                                        : MailOpen
                                                "
                                                class="size-4 shrink-0 text-muted-foreground"
                                            />
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-medium text-foreground"
                                                >
                                                    {{ inquiry.name }}
                                                </p>
                                                <p
                                                    class="truncate text-xs text-muted-foreground"
                                                >
                                                    {{ inquiry.email }}
                                                </p>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            v-if="
                                                inquiry.type === 'pro_request'
                                            "
                                            variant="default"
                                        >
                                            <Radio class="mr-1 size-3" />
                                            {{ t('inquiries.type_pro') }}
                                        </Badge>
                                        <Badge v-else variant="secondary">
                                            {{ t('inquiries.type_contact') }}
                                        </Badge>
                                        <p
                                            v-if="inquiry.station_name"
                                            class="mt-1 truncate text-xs text-muted-foreground"
                                        >
                                            {{ inquiry.station_name }}
                                        </p>
                                    </TableCell>
                                    <TableCell class="max-w-[240px]">
                                        <p
                                            class="truncate text-sm text-muted-foreground"
                                        >
                                            {{ inquiry.message || '-' }}
                                        </p>
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            :variant="
                                                getStatusVariant(inquiry.status)
                                            "
                                        >
                                            {{
                                                t(
                                                    `inquiries.status_${inquiry.status}`,
                                                )
                                            }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        class="text-sm whitespace-nowrap text-muted-foreground"
                                    >
                                        {{ formatDate(inquiry.created_at) }}
                                    </TableCell>
                                    <TableCell @click.stop>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger as-child>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    class="size-8"
                                                >
                                                    <MoreHorizontal
                                                        class="size-4"
                                                    />
                                                    <span class="sr-only">{{
                                                        t('inquiries.actions')
                                                    }}</span>
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                <DropdownMenuItem
                                                    @click="
                                                        openInquiry(inquiry)
                                                    "
                                                >
                                                    <MailOpen
                                                        class="mr-2 size-4"
                                                    />
                                                    {{ t('inquiries.view') }}
                                                </DropdownMenuItem>
                                                <DropdownMenuItem
                                                    v-if="
                                                        inquiry.status !==
                                                        'archived'
                                                    "
                                                    @click="
                                                        changeStatus(
                                                            inquiry,
                                                            'archived',
                                                        )
                                                    "
                                                >
                                                    <Archive
                                                        class="mr-2 size-4"
                                                    />
                                                    {{ t('inquiries.archive') }}
                                                </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <AdminTablePagination
                        v-if="inquiries.last_page > 1"
                        class="mt-4 border-t pt-4"
                        :links="inquiries.links"
                        :label="
                            t('inquiries.total', { count: inquiries.total })
                        "
                    />
                </CardContent>
            </Card>
        </div>

        <!-- Detail dialog -->
        <Dialog
            :open="viewedInquiry !== null"
            @update:open="
                (open: boolean) => {
                    if (!open) viewedInquiry = null;
                }
            "
        >
            <DialogContent class="sm:max-w-lg">
                <template v-if="viewedInquiry">
                    <DialogHeader>
                        <DialogTitle class="text-left">
                            {{ viewedInquiry.name }}
                        </DialogTitle>
                        <DialogDescription class="text-left">
                            {{ viewedInquiry.email }} &bull;
                            {{ formatDate(viewedInquiry.created_at) }}
                        </DialogDescription>
                    </DialogHeader>
                    <div
                        v-if="viewedInquiry.station_name"
                        class="rounded-md bg-muted/50 px-3 py-2 text-sm"
                    >
                        <span class="font-medium text-foreground">
                            {{ t('front.pro.station_name') }}:
                        </span>
                        {{ viewedInquiry.station_name }}
                    </div>
                    <p
                        class="text-sm leading-relaxed whitespace-pre-wrap text-foreground"
                    >
                        {{ viewedInquiry.message }}
                    </p>
                    <DialogClose as-child>
                        <Button variant="outline" class="mt-2">
                            {{ t('common.actions.close') }}
                        </Button>
                    </DialogClose>
                </template>
            </DialogContent>
        </Dialog>
    </div>
</template>
