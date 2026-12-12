<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    LayoutGrid,
    LogIn,
    MoreHorizontal,
    Plus,
    Search,
    Shield,
    Table as TableIcon,
    Trash2,
    UserCheck,
    UserCog,
    UserX,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import AdminTablePagination from '@/components/AdminTablePagination.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    create,
    destroy,
    edit,
    impersonate,
    index,
} from '@/routes/admin/users';

interface UserItem {
    id: number;
    name: string;
    email: string;
    role: string;
    email_verified_at: string | null;
    created_at: string | null;
    is_current_user: boolean;
    can_impersonate: boolean;
}

interface Props {
    users: {
        data: UserItem[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        current_page: number;
        last_page: number;
        total: number;
    };
    filters: {
        search: string;
        role: string;
        status: string;
        sort_by: string;
        sort_order: string;
    };
    roles: Array<{ value: string; label: string }>;
}

const props = defineProps<Props>();
const { t } = useI18n();

const search = ref(props.filters.search);
const selectedRole = ref(props.filters.role || 'all');
const selectedStatus = ref(props.filters.status || 'all');
const viewMode = ref<'table' | 'cards'>('table');

const userToDelete = ref<UserItem | null>(null);
const isDeleteDialogOpen = ref(false);

const applyFilters = () => {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            role: selectedRole.value === 'all' ? undefined : selectedRole.value,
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

watch(search, () => {
    applyFilters();
});

const handleRoleChange = (val: unknown) => {
    if (typeof val === 'string') {
        selectedRole.value = val;
        applyFilters();
    }
};

const handleStatusChange = (val: unknown) => {
    if (typeof val === 'string') {
        selectedStatus.value = val;
        applyFilters();
    }
};

const clearFilters = () => {
    search.value = '';
    selectedRole.value = 'all';
    selectedStatus.value = 'all';
    applyFilters();
};

const hasActiveFilters = computed(() => {
    return (
        !!search.value ||
        selectedRole.value !== 'all' ||
        selectedStatus.value !== 'all'
    );
});

const getInitials = (name: string) => {
    return name
        .split(' ')
        .map((part) => part[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();
};

const getRoleBadgeVariant = (role: string) => {
    switch (role) {
        case 'super_admin':
            return 'destructive';
        case 'admin':
            return 'default';
        case 'radio_manager':
            return 'secondary';
        case 'editor':
            return 'outline';
        default:
            return 'outline';
    }
};

const loginAs = (user: UserItem) => {
    router.post(impersonate.url({ user: user.id }));
};

const confirmDelete = (user: UserItem) => {
    userToDelete.value = user;
    isDeleteDialogOpen.value = true;
};

const executeDelete = () => {
    if (!userToDelete.value) {
        return;
    }

    router.delete(destroy.url({ user: userToDelete.value.id }), {
        onSuccess: () => {
            isDeleteDialogOpen.value = false;
            userToDelete.value = null;
        },
    });
};

const formatDate = (dateStr: string | null) => {
    if (!dateStr) {
        return '-';
    }

    return new Date(dateStr).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <div>
        <Head :title="t('users.title')" />

        <div class="space-y-6 p-6">
            <!-- Header Section with Top-Right Action -->
            <AdminPageHeader
                :title="t('users.title')"
                :description="t('users.description')"
            >
                <template #actions>
                    <Button as-child class="shadow-sm">
                        <Link :href="create.url()">
                            <Plus class="mr-2 size-4" />
                            {{ t('users.add_user') }}
                        </Link>
                    </Button>
                </template>
            </AdminPageHeader>

            <!-- Filters & View Mode Switcher -->
            <div
                class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
            >
                <!-- Search & Dropdowns -->
                <div
                    class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center"
                >
                    <div class="relative flex-1">
                        <Search
                            class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="text"
                            :placeholder="t('users.search_placeholder')"
                            class="pl-9"
                        />
                    </div>

                    <div class="w-full sm:w-44">
                        <Select
                            :model-value="selectedRole"
                            @update:model-value="handleRoleChange"
                        >
                            <SelectTrigger class="w-full">
                                <SelectValue
                                    :placeholder="t('users.all_roles')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('users.all_roles')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ t(`users.roles.${r.value}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="w-full sm:w-44">
                        <Select
                            :model-value="selectedStatus"
                            @update:model-value="handleStatusChange"
                        >
                            <SelectTrigger class="w-full">
                                <SelectValue
                                    :placeholder="t('users.all_statuses')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('users.all_statuses')
                                }}</SelectItem>
                                <SelectItem value="verified">{{
                                    t('users.verified')
                                }}</SelectItem>
                                <SelectItem value="unverified">{{
                                    t('users.unverified')
                                }}</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <Button
                        v-if="hasActiveFilters"
                        variant="ghost"
                        size="sm"
                        @click="clearFilters"
                        class="h-9 px-3 text-xs"
                    >
                        <X class="mr-1.5 size-3.5" />
                        {{ t('users.clear_filters') }}
                    </Button>
                </div>

                <!-- View Switcher Toggle -->
                <div
                    class="inline-flex h-9 items-center self-end rounded-lg bg-muted p-1 text-muted-foreground sm:self-auto"
                >
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-md px-3 py-1 text-xs font-medium whitespace-nowrap ring-offset-background transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50"
                        :class="[
                            viewMode === 'table'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'hover:text-foreground',
                        ]"
                        @click="viewMode = 'table'"
                    >
                        <TableIcon class="mr-1.5 size-3.5" />
                        {{ t('users.table_view') }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-md px-3 py-1 text-xs font-medium whitespace-nowrap ring-offset-background transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50"
                        :class="[
                            viewMode === 'cards'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'hover:text-foreground',
                        ]"
                        @click="viewMode = 'cards'"
                    >
                        <LayoutGrid class="mr-1.5 size-3.5" />
                        {{ t('users.card_view') }}
                    </button>
                </div>
            </div>

            <!-- Table View -->
            <Card
                v-if="viewMode === 'table'"
                class="overflow-hidden border-border bg-card shadow-sm"
            >
                <CardHeader class="border-b px-6 py-4">
                    <CardTitle class="text-base font-semibold">
                        {{ t('users.title') }} ({{ users.total }})
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b bg-muted/50 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="min-w-[240px] px-6 py-3">
                                        {{ t('users.user') }}
                                    </th>
                                    <th class="px-6 py-3">
                                        {{ t('users.role') }}
                                    </th>
                                    <th class="px-6 py-3">
                                        {{ t('users.verified_status') }}
                                    </th>
                                    <th class="px-6 py-3">
                                        {{ t('users.created_at') }}
                                    </th>
                                    <th class="px-6 py-3 text-right">
                                        {{ t('users.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="u in users.data"
                                    :key="u.id"
                                    class="transition-colors hover:bg-muted/50"
                                >
                                    <td class="px-6 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <Avatar class="size-9">
                                                <AvatarFallback
                                                    class="bg-primary/10 text-xs font-semibold text-primary"
                                                >
                                                    {{ getInitials(u.name) }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div class="min-w-0 flex-1">
                                                <div
                                                    class="flex items-center gap-2"
                                                >
                                                    <span
                                                        class="truncate font-medium text-foreground"
                                                        >{{ u.name }}</span
                                                    >
                                                    <Badge
                                                        v-if="u.is_current_user"
                                                        variant="outline"
                                                        class="h-4 px-1.5 py-0 text-[10px]"
                                                    >
                                                        {{ t('users.you') }}
                                                    </Badge>
                                                </div>
                                                <p
                                                    class="truncate text-xs text-muted-foreground"
                                                >
                                                    {{ u.email }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <Badge
                                            :variant="
                                                getRoleBadgeVariant(u.role)
                                            "
                                            class="capitalize"
                                        >
                                            <Shield class="mr-1 size-3" />
                                            {{ t(`users.roles.${u.role}`) }}
                                        </Badge>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <div class="flex items-center gap-1.5">
                                            <template
                                                v-if="u.email_verified_at"
                                            >
                                                <CheckCircle2
                                                    class="size-4 text-green-500"
                                                />
                                                <span
                                                    class="text-xs font-medium text-foreground"
                                                    >{{
                                                        t('users.verified')
                                                    }}</span
                                                >
                                            </template>
                                            <template v-else>
                                                <UserX
                                                    class="size-4 text-muted-foreground"
                                                />
                                                <span
                                                    class="text-xs text-muted-foreground"
                                                    >{{
                                                        t('users.unverified')
                                                    }}</span
                                                >
                                            </template>
                                        </div>
                                    </td>
                                    <td
                                        class="px-6 py-3.5 text-xs text-muted-foreground"
                                    >
                                        {{ formatDate(u.created_at) }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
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
                                                        t(
                                                            'users.actions_tooltip',
                                                        )
                                                    }}</span>
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent
                                                align="end"
                                                class="w-44"
                                            >
                                                <DropdownMenuItem as-child>
                                                    <Link
                                                        :href="
                                                            edit.url({
                                                                user: u.id,
                                                            })
                                                        "
                                                        class="cursor-pointer"
                                                    >
                                                        <UserCog
                                                            class="mr-2 size-4"
                                                        />
                                                        {{
                                                            t('users.edit_user')
                                                        }}
                                                    </Link>
                                                </DropdownMenuItem>
                                                <DropdownMenuItem
                                                    v-if="u.can_impersonate"
                                                    class="cursor-pointer"
                                                    @click="loginAs(u)"
                                                >
                                                    <LogIn
                                                        class="mr-2 size-4"
                                                    />
                                                    {{ t('users.login_as') }}
                                                </DropdownMenuItem>
                                                <template
                                                    v-if="!u.is_current_user"
                                                >
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem
                                                        class="cursor-pointer text-destructive focus:text-destructive"
                                                        @click="
                                                            confirmDelete(u)
                                                        "
                                                    >
                                                        <Trash2
                                                            class="mr-2 size-4"
                                                        />
                                                        {{
                                                            t(
                                                                'users.delete_user',
                                                            )
                                                        }}
                                                    </DropdownMenuItem>
                                                </template>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </td>
                                </tr>

                                <tr v-if="users.data.length === 0">
                                    <td
                                        colspan="5"
                                        class="h-32 text-center text-muted-foreground"
                                    >
                                        {{ t('users.no_users_found') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Card Grid View (Mobile / Preferred Card Mode) -->
            <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card
                    v-for="u in users.data"
                    :key="u.id"
                    class="flex flex-col justify-between border-border bg-card shadow-sm transition-shadow hover:shadow-md"
                >
                    <CardHeader class="border-b p-4 pb-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <Avatar class="size-10">
                                    <AvatarFallback
                                        class="bg-primary/10 text-sm font-semibold text-primary"
                                    >
                                        {{ getInitials(u.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <h3
                                            class="truncate text-sm font-semibold text-foreground"
                                        >
                                            {{ u.name }}
                                        </h3>
                                        <Badge
                                            v-if="u.is_current_user"
                                            variant="outline"
                                            class="px-1 py-0 text-[10px]"
                                        >
                                            {{ t('users.you') }}
                                        </Badge>
                                    </div>
                                    <p
                                        class="truncate text-xs text-muted-foreground"
                                    >
                                        {{ u.email }}
                                    </p>
                                </div>
                            </div>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-8 shrink-0"
                                    >
                                        <MoreHorizontal class="size-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-44">
                                    <DropdownMenuItem as-child>
                                        <Link
                                            :href="edit.url({ user: u.id })"
                                            class="cursor-pointer"
                                        >
                                            <UserCog class="mr-2 size-4" />
                                            {{ t('users.edit_user') }}
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="u.can_impersonate"
                                        class="cursor-pointer"
                                        @click="loginAs(u)"
                                    >
                                        <LogIn class="mr-2 size-4" />
                                        {{ t('users.login_as') }}
                                    </DropdownMenuItem>
                                    <template v-if="!u.is_current_user">
                                        <DropdownMenuSeparator />
                                        <DropdownMenuItem
                                            class="cursor-pointer text-destructive focus:text-destructive"
                                            @click="confirmDelete(u)"
                                        >
                                            <Trash2 class="mr-2 size-4" />
                                            {{ t('users.delete_user') }}
                                        </DropdownMenuItem>
                                    </template>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3 p-4 pt-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-muted-foreground">{{
                                t('users.role')
                            }}</span>
                            <Badge
                                :variant="getRoleBadgeVariant(u.role)"
                                class="capitalize"
                            >
                                {{ t(`users.roles.${u.role}`) }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-muted-foreground">{{
                                t('users.status')
                            }}</span>
                            <div class="flex items-center gap-1">
                                <template v-if="u.email_verified_at">
                                    <UserCheck
                                        class="size-3.5 text-green-500"
                                    />
                                    <span class="font-medium text-foreground">{{
                                        t('users.verified')
                                    }}</span>
                                </template>
                                <template v-else>
                                    <UserX
                                        class="size-3.5 text-muted-foreground"
                                    />
                                    <span class="text-muted-foreground">{{
                                        t('users.unverified')
                                    }}</span>
                                </template>
                            </div>
                        </div>
                        <div
                            class="flex items-center justify-between border-t pt-1 text-xs"
                        >
                            <span class="text-muted-foreground">{{
                                t('users.created_at')
                            }}</span>
                            <span class="text-foreground">{{
                                formatDate(u.created_at)
                            }}</span>
                        </div>
                    </CardContent>
                </Card>

                <div
                    v-if="users.data.length === 0"
                    class="col-span-full py-12 text-center text-muted-foreground"
                >
                    {{ t('users.no_users_found') }}
                </div>
            </div>

            <!-- Pagination Bar -->
            <AdminTablePagination
                class="border-t pt-4"
                :links="users.links"
                :label="t('users.total_users', { count: users.total })"
            />

            <!-- Delete Confirmation Dialog -->
            <Dialog
                :open="isDeleteDialogOpen"
                @update:open="isDeleteDialogOpen = $event"
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{
                            t('users.confirm_delete_title')
                        }}</DialogTitle>
                        <DialogDescription>
                            {{ t('users.confirm_delete_description') }}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button
                                variant="outline"
                                @click="isDeleteDialogOpen = false"
                            >
                                {{ t('users.cancel') }}
                            </Button>
                        </DialogClose>
                        <Button variant="destructive" @click="executeDelete">
                            {{ t('users.delete_user') }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
