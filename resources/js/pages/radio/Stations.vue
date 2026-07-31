<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import StationFilterHeader from '@/pages/radio/stations/StationFilterHeader.vue';
import StationQuickEditModal from '@/pages/radio/stations/StationQuickEditModal.vue';
import StationTable from '@/pages/radio/stations/StationTable.vue';
import type {Category, Station} from '@/pages/radio/stations/StationTable.vue';
import { refresh as radioStationsRefresh } from '@/routes/admin/radio';
import {
    create as radioStationsCreate,
    index as radioStationsIndex,
    quickUpdate as radioStationsQuickUpdate,
} from '@/routes/admin/radio/stations';
import { duplicate as radioStationsDuplicate } from '@/routes/admin/radio/stations';
import { destroy as radioStationsDestroy } from '@/routes/admin/radio/stations';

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
const isRefreshing = ref(false);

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

function handleRefreshAll() {
    isRefreshing.value = true;
    router.post(
        radioStationsRefresh.url(0),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isRefreshing.value = false;
            },
        },
    );
}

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
    <Head :title="$t('radio.stations.page_title')" />

    <div class="space-y-6 p-6">
        <!-- Header & Filters Bar -->
        <StationFilterHeader
            v-model:search-query="searchQuery"
            v-model:selected-category="selectedCategory"
            :categories="categories.data"
            :is-refreshing="isRefreshing"
            :create-station-url="createStationUrl"
            @refresh="handleRefreshAll"
        />

        <!-- Stations Datatable -->
        <StationTable
            :stations="stations.data"
            :can-delete="canDelete"
            @quick-edit="openQuickEdit"
            @duplicate="duplicateStation"
            @refresh-metadata="refreshMetadata"
            @delete="deleteStation"
        />

        <!-- Quick Edit Modal -->
        <StationQuickEditModal
            v-model:open="isQuickEditOpen"
            :station="quickEditStation"
            :form="quickEditForm"
            :categories="categories.data"
            @submit="submitQuickEdit"
        />
    </div>
</template>
