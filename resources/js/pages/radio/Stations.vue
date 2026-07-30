<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Edit,
    MoreVertical,
    Plus,
    RefreshCw,
    Search,
    Trash2,
    Copy,
    ExternalLink,
} from '@lucide/vue';
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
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
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { refresh as radioStationsRefresh } from '@/routes/admin/radio';
import {
    create as radioStationsCreate,
    edit as radioStationsEdit,
    index as radioStationsIndex,
    quickUpdate as radioStationsQuickUpdate,
} from '@/routes/admin/radio/stations';
import { duplicate as radioStationsDuplicate } from '@/routes/admin/radio/stations';
import { destroy as radioStationsDestroy } from '@/routes/admin/radio/stations';

interface Category {
    id: number;
    name: string;
    slug: string;
}

interface Station {
    id: number;
    name: string;
    slug: string;
    provider: string;
    website: string | null;
    genre: string | null;
    category_id: number | null;
    category: Category | null;
    status: 'draft' | 'published';
    visibility: 'public' | 'private';
    logo_url: string | null;
    health_status: 'healthy' | 'warning' | 'offline';
    listeners: number;
    metadata: {
        title: string;
        artist: string;
        listeners: number;
    };
    updated_at: string;
}

const props = defineProps<{
    stations: {
        data: Station[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            links: Array<{
                url: string | null;
                label: string;
                active: boolean;
            }>;
        };
    };
    categories: { data: Category[] };
    filters: { search?: string; category_id?: string };
}>();

const page = usePage();
const { t } = useI18n();

const canDelete = computed(
    () =>
        (page.props.auth.can as { radio?: { delete?: boolean } })?.radio
            ?.delete ?? false,
);
const createStationUrl = radioStationsCreate.url();

// Search & Filter
const searchQuery = ref(props.filters.search || '');
const selectedCategory = ref(props.filters.category_id || 'all');
const searchTimeout = ref<any>(null);

function triggerSearch() {
    if (searchTimeout.value) {
        clearTimeout(searchTimeout.value);
    }

    searchTimeout.value = setTimeout(() => {
        router.get(
            radioStationsIndex.url(),
            {
                search: searchQuery.value,
                category_id:
                    selectedCategory.value === 'all'
                        ? undefined
                        : selectedCategory.value,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    }, 300);
}

watch([searchQuery, selectedCategory], () => {
    triggerSearch();
});

onBeforeUnmount(() => {
    if (searchTimeout.value) {
        clearTimeout(searchTimeout.value);
    }
});

// Quick Edit Modal
const isQuickEditOpen = ref(false);
const quickEditStation = ref<Station | null>(null);
const quickEditForm = useForm({
    name: '',
    category_id: null as string | null,
    status: 'draft' as 'draft' | 'published',
    visibility: 'public' as 'public' | 'private',
});

function openQuickEdit(station: Station) {
    quickEditStation.value = station;
    quickEditForm.name = station.name;
    quickEditForm.category_id = station.category_id?.toString() ?? null;
    quickEditForm.status = station.status;
    quickEditForm.visibility = station.visibility;
    isQuickEditOpen.value = true;
}

function submitQuickEdit() {
    if (!quickEditStation.value) {
        return;
    }

    quickEditForm.put(radioStationsQuickUpdate.url(quickEditStation.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isQuickEditOpen.value = false;
            toast.success(t('radio.stations.update_success'));
        },
        onError: () => {
            toast.error(t('radio.stations.update_error'));
        },
    });
}

// Actions
function duplicateStation(id: number) {
    router.post(radioStationsDuplicate.url(id), {}, { preserveScroll: true });
}

function deleteStation(id: number) {
    if (confirm(t('radio.stations.delete_confirm'))) {
        router.delete(radioStationsDestroy.url(id));
    }
}

function refreshMetadata(id: number) {
    router.post(radioStationsRefresh.url(id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="$t('radio.stations.title')" />

    <div class="space-y-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-foreground">
                    {{ $t('radio.stations.title') }}
                </h1>
                <p class="text-muted-foreground">
                    {{ $t('radio.admin.title') }}
                </p>
            </div>

            <Link :href="createStationUrl">
                <Button class="flex items-center gap-2">
                    <Plus class="size-4" />
                    <span>{{ $t('radio.stations.create') }}</span>
                </Button>
            </Link>
        </div>

        <!-- Filters -->
        <Card class="border-border bg-card">
            <CardContent
                class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center"
            >
                <div class="relative flex-1">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="searchQuery"
                        :placeholder="$t('radio.stations.title') + '...'"
                        class="pl-9"
                    />
                </div>

                <div class="w-full sm:w-48">
                    <Select v-model="selectedCategory">
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="$t('radio.stations.category')"
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">
                                {{ $t('radio.stations.all_categories') }}
                            </SelectItem>
                            <SelectItem
                                v-for="cat in categories.data"
                                :key="cat.id"
                                :value="cat.id.toString()"
                            >
                                {{ cat.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Stations Table -->
        <div
            class="overflow-x-auto rounded-lg border border-border bg-card shadow-sm"
        >
            <table
                class="w-full min-w-full border-collapse text-left text-sm text-foreground"
            >
                <thead
                    class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="w-12 whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.logo') }}
                        </th>
                        <th class="whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.name') }}
                        </th>
                        <th class="hidden md:table-cell whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.category') }}
                        </th>
                        <th class="w-24 whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.status') }}
                        </th>
                        <th class="w-24 whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.health') }}
                        </th>
                        <th class="hidden sm:table-cell w-20 whitespace-nowrap px-4 py-3 text-right">
                            {{ $t('radio.stations.listeners') }}
                        </th>
                        <th class="hidden lg:table-cell max-w-[200px] whitespace-nowrap px-4 py-3">
                            {{ $t('radio.stations.current_song') }}
                        </th>
                        <th class="w-10 whitespace-nowrap px-4 py-3 text-right"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-if="stations.data.length === 0">
                        <td
                            colspan="8"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            {{ $t('radio.stations.no_stations') }}
                        </td>
                    </tr>
                    <tr
                        v-for="station in stations.data"
                        :key="station.id"
                        class="transition-colors hover:bg-muted/30"
                    >
                        <td class="px-4 py-3">
                            <div
                                class="flex size-9 items-center justify-center overflow-hidden rounded border border-border bg-muted shadow-inner"
                            >
                                <img
                                    v-if="station.logo_url"
                                    :src="station.logo_url"
                                    class="size-full object-cover"
                                    :alt="$t('radio.stations.logo')"
                                />
                                <Activity
                                    v-else
                                    class="size-4 text-muted-foreground"
                                />
                            </div>
                        </td>
                        <td class="px-4 py-3 font-medium">
                            <div class="flex flex-col">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                    >{{ station.name }}</span
                                >
                                <span class="text-xs text-muted-foreground">{{
                                    station.genre || '-'
                                }}</span>
                                <a
                                    v-if="station.website"
                                    :href="station.website"
                                    target="_blank"
                                    class="mt-0.5 flex items-center gap-1 text-xs text-primary hover:underline"
                                >
                                    <span>{{
                                        $t('radio.stations.website')
                                    }}</span>
                                    <ExternalLink class="size-3" />
                                </a>
                            </div>
                        </td>
                        <td class="hidden md:table-cell px-4 py-3">
                            <Badge
                                variant="secondary"
                                class="bg-muted text-foreground hover:bg-muted"
                            >
                                {{
                                    station.category
                                        ? station.category.name
                                        : '-'
                                }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    station.status === 'published'
                                        ? 'default'
                                        : 'secondary'
                                "
                                class="capitalize text-xs"
                            >
                                {{ station.status }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="{
                                    'bg-green-500/10 text-green-500':
                                        station.health_status === 'healthy',
                                    'bg-yellow-500/10 text-yellow-500':
                                        station.health_status === 'warning',
                                    'bg-red-500/10 text-red-500':
                                        station.health_status === 'offline',
                                }"
                            >
                                <span
                                    class="size-1.5 rounded-full"
                                    :class="{
                                        'bg-green-500':
                                            station.health_status === 'healthy',
                                        'bg-yellow-500':
                                            station.health_status === 'warning',
                                        'bg-red-500':
                                            station.health_status === 'offline',
                                    }"
                                ></span>
                                {{ station.health_status }}
                            </span>
                        </td>
                        <td
                            class="hidden sm:table-cell px-4 py-3 text-right font-mono font-semibold text-sm"
                        >
                            {{ station.metadata?.listeners ?? 0 }}
                        </td>
                        <td class="hidden lg:table-cell max-w-[200px] px-4 py-3">
                            <div
                                v-if="station.metadata?.title"
                                class="flex max-w-full flex-col overflow-hidden"
                                :title="station.metadata.artist ? `${station.metadata.title} — ${station.metadata.artist}` : station.metadata.title"
                            >
                                <span
                                    class="truncate text-xs font-medium text-foreground"
                                    >{{ station.metadata.title }}</span
                                >
                                <span
                                    class="truncate text-[11px] text-muted-foreground"
                                    >{{
                                        station.metadata.artist ||
                                        'Unknown Artist'
                                    }}</span
                                >
                            </div>
                            <span v-else class="text-xs text-muted-foreground italic">{{
                                $t('radio.stations.offline')
                            }}</span>
                        </td>
                        <td class="w-10 whitespace-nowrap px-4 py-3 text-right">
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-8"
                                    >
                                        <MoreVertical class="size-4" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    <DropdownMenuItem as-child>
                                        <Link
                                            :href="
                                                radioStationsEdit.url(
                                                    station.id,
                                                )
                                            "
                                            class="flex w-full cursor-pointer items-center gap-2"
                                        >
                                            <Edit
                                                class="size-4 text-muted-foreground"
                                            />
                                            <span>{{
                                                $t('radio.stations.edit')
                                            }}</span>
                                        </Link>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        @click="openQuickEdit(station)"
                                    >
                                        <span
                                            class="flex w-full cursor-pointer items-center gap-2"
                                        >
                                            <Edit
                                                class="size-4 text-muted-foreground"
                                            />
                                            <span>{{
                                                $t('radio.stations.quick_edit')
                                            }}</span>
                                        </span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        @click="refreshMetadata(station.id)"
                                    >
                                        <span
                                            class="flex w-full cursor-pointer items-center gap-2"
                                        >
                                            <RefreshCw
                                                class="size-4 text-muted-foreground"
                                            />
                                            <span>{{
                                                $t(
                                                    'radio.stations.refresh_metadata',
                                                )
                                            }}</span>
                                        </span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        @click="duplicateStation(station.id)"
                                    >
                                        <span
                                            class="flex w-full cursor-pointer items-center gap-2"
                                        >
                                            <Copy
                                                class="size-4 text-muted-foreground"
                                            />
                                            <span>{{
                                                $t('radio.stations.duplicate')
                                            }}</span>
                                        </span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="canDelete"
                                        @click="deleteStation(station.id)"
                                        class="text-red-500 focus:text-red-500"
                                    >
                                        <span
                                            class="flex w-full cursor-pointer items-center gap-2"
                                        >
                                            <Trash2 class="size-4" />
                                            <span>{{
                                                $t('radio.stations.delete')
                                            }}</span>
                                        </span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div
            v-if="stations.meta && stations.meta.last_page > 1"
            class="flex justify-center gap-2"
        >
            <Component
                :is="link.url ? Link : 'span'"
                v-for="link in stations.meta.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded px-3 py-1.5 text-sm transition-colors"
                :class="{
                    'bg-primary font-semibold text-primary-foreground':
                        link.active,
                    'text-muted-foreground hover:bg-muted':
                        !link.active && link.url,
                    'cursor-not-allowed text-muted-foreground opacity-50':
                        !link.url,
                }"
            >
                <span v-html="link.label" />
            </Component>
        </div>

        <!-- Quick Edit Dialog -->
        <Dialog v-model:open="isQuickEditOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        $t('radio.stations.quick_edit')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{ $t('radio.stations.quick_edit') }} basic fields.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitQuickEdit" class="space-y-4">
                    <div class="space-y-2">
                        <Label for="quick-name">{{
                            $t('radio.stations.name')
                        }}</Label>
                        <Input
                            id="quick-name"
                            v-model="quickEditForm.name"
                            required
                        />
                        <InputError :message="quickEditForm.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="quick-category">{{
                            $t('radio.stations.category')
                        }}</Label>
                        <Select v-model="quickEditForm.category_id">
                            <SelectTrigger class="w-full">
                                <SelectValue placeholder="Select Category" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="cat in categories.data"
                                    :key="cat.id"
                                    :value="cat.id.toString()"
                                >
                                    {{ cat.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="quickEditForm.errors.category_id"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="quick-status">{{
                                $t('radio.stations.status')
                            }}</Label>
                            <Select v-model="quickEditForm.status">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="draft">{{
                                        $t('radio.stations.draft')
                                    }}</SelectItem>
                                    <SelectItem value="published">{{
                                        $t('radio.stations.published')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="quickEditForm.errors.status"
                            />
                        </div>

                        <div class="space-y-2">
                            <Label for="quick-visibility">{{
                                $t('radio.stations.visibility')
                            }}</Label>
                            <Select v-model="quickEditForm.visibility">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="public">{{
                                        $t('radio.stations.public')
                                    }}</SelectItem>
                                    <SelectItem value="private">{{
                                        $t('radio.stations.private')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="quickEditForm.errors.visibility"
                            />
                        </div>
                    </div>

                    <DialogFooter class="pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isQuickEditOpen = false"
                        >
                            {{ $t('radio.stations.cancel') }}
                        </Button>
                        <Button
                            type="submit"
                            :disabled="quickEditForm.processing"
                        >
                            {{
                                quickEditForm.processing
                                    ? $t('common.states.saving')
                                    : $t('common.actions.save')
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
