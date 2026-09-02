<script setup lang="ts">
import { Search, Shield, Flame } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { PET_STAGES, QUALITY_COLORS } from '@/components/xpet/data/constants';
import XPetListenerInspectorModal from '@/pages/xpet/admin/modals/XPetListenerInspectorModal.vue';
import type { ListenerPetRow } from '@/pages/xpet/admin/modals/XPetListenerInspectorModal.vue';

const { t } = useI18n();

const listeners = ref<ListenerPetRow[]>([]);
const totalListeners = ref(0);
const currentPage = ref(1);
const lastPage = ref(1);
const isLoading = ref(false);
const errorMessage = ref<string | null>(null);

const searchQuery = ref('');
const filterStage = ref('all');
const minStreak = ref(0);

const selectedPet = ref<ListenerPetRow | null>(null);
const showInspector = ref(false);

async function fetchListeners(page = 1) {
    isLoading.value = true;
    errorMessage.value = null;

    try {
        const params = new URLSearchParams({
            page: page.toString(),
            search: searchQuery.value,
            stage: filterStage.value !== 'all' ? filterStage.value : '',
            min_streak: minStreak.value.toString(),
        });
        const res = await fetch(`/admin/xpet/listeners?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const json = await res.json();

        if (res.ok && json.status) {
            listeners.value = json.data;
            currentPage.value = json.meta.current_page;
            lastPage.value = json.meta.last_page;
            totalListeners.value = json.meta.total;
        } else {
            errorMessage.value = json.message || t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isLoading.value = false;
    }
}

onMounted(() => {
    fetchListeners();
});

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
watch([searchQuery, filterStage, minStreak], () => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    debounceTimer = setTimeout(() => {
        fetchListeners(1);
    }, 300);
});

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }
});

function openInspector(pet: ListenerPetRow) {
    selectedPet.value = pet;
    showInspector.value = true;
}

function handleSaved() {
    fetchListeners(currentPage.value);
}
</script>

<template>
    <div class="space-y-4">
        <!-- Filter Controls -->
        <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
            <CardContent class="flex flex-wrap items-center gap-3 p-4">
                <!-- Search -->
                <div class="relative min-w-[220px] flex-1">
                    <Search
                        class="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        :placeholder="
                            $t('xpet.admin.listeners.search_placeholder')
                        "
                        class="h-9 rounded-2xl pl-9 text-xs"
                    />
                </div>

                <!-- Stage Filter -->
                <div class="w-36">
                    <Select v-model="filterStage">
                        <SelectTrigger class="h-9 rounded-2xl text-xs">
                            <SelectValue
                                :placeholder="
                                    $t('xpet.admin.listeners.all_stages')
                                "
                            />
                        </SelectTrigger>
                        <SelectContent class="rounded-2xl">
                            <SelectItem value="all">{{
                                $t('xpet.admin.listeners.all_stages')
                            }}</SelectItem>
                            <SelectItem
                                v-for="(val, key) in PET_STAGES"
                                :key="key"
                                :value="val"
                            >
                                {{ key }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardContent>
        </Card>

        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Roster Table -->
        <Card
            class="overflow-hidden rounded-3xl border-border bg-card/60 shadow-xs"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead
                        class="border-b border-border/80 bg-muted/40 font-black text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">
                                {{ $t('xpet.admin.listeners.col_listener') }}
                            </th>
                            <th class="px-4 py-3">
                                {{ $t('xpet.admin.listeners.col_companion') }}
                            </th>
                            <th class="px-4 py-3">
                                {{ $t('xpet.admin.listeners.col_stage') }}
                            </th>
                            <th class="px-4 py-3">
                                {{ $t('xpet.admin.listeners.col_level') }}
                            </th>
                            <th class="px-4 py-3">
                                {{ $t('xpet.admin.listeners.col_streak') }}
                            </th>
                            <th class="px-4 py-3 text-right">
                                {{ $t('xpet.admin.listeners.col_actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-border/40 font-medium text-foreground"
                    >
                        <tr v-if="isLoading">
                            <td
                                colspan="6"
                                class="p-8 text-center text-muted-foreground"
                            >
                                <div
                                    class="inline-block size-6 animate-spin rounded-full border-2 border-primary border-t-transparent"
                                />
                            </td>
                        </tr>
                        <tr v-else-if="listeners.length === 0">
                            <td
                                colspan="6"
                                class="p-8 text-center text-muted-foreground"
                            >
                                {{ $t('xpet.admin.listeners.no_listeners') }}
                            </td>
                        </tr>
                        <tr
                            v-for="pet in listeners"
                            :key="pet.id"
                            class="transition-colors hover:bg-muted/20"
                        >
                            <!-- Listener Name & Email -->
                            <td class="px-4 py-3">
                                <div class="font-bold text-foreground">
                                    {{
                                        pet.user?.name ||
                                        $t('xpet.admin.listeners.unknown')
                                    }}
                                </div>
                                <div class="text-[11px] text-muted-foreground">
                                    {{ pet.user?.email }}
                                </div>
                            </td>

                            <!-- Companion Name & Skin -->
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <img
                                        :src="`/images/xpet/skins/${pet.outfits.skin || 'Cat'}/left.png`"
                                        class="size-7 object-contain"
                                        alt=""
                                    />
                                    <div>
                                        <div class="font-black text-foreground">
                                            {{ pet.pet_name }}
                                        </div>
                                        <div
                                            class="text-[10px] text-muted-foreground"
                                        >
                                            {{ pet.outfits.skin }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Stage -->
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold tracking-wider uppercase"
                                    :style="{
                                        color:
                                            QUALITY_COLORS[
                                                pet.stage.toLowerCase()
                                            ] || '#0D9488',
                                        borderColor: `${QUALITY_COLORS[pet.stage.toLowerCase()] || '#0D9488'}40`,
                                        backgroundColor: `${QUALITY_COLORS[pet.stage.toLowerCase()] || '#0D9488'}15`,
                                    }"
                                >
                                    {{ pet.stage }}
                                </span>
                            </td>

                            <!-- Level & EXP -->
                            <td class="px-4 py-3">
                                <div class="font-black text-foreground">
                                    Lv. {{ pet.level }}
                                </div>
                                <div class="text-[10px] text-muted-foreground">
                                    {{
                                        $t('xpet.admin.listeners.exp_value', {
                                            exp: pet.total_exp,
                                        })
                                    }}
                                </div>
                            </td>

                            <!-- Streak -->
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center gap-1 rounded-xl bg-amber-500/15 px-2 py-0.5 text-xs font-black text-amber-500"
                                >
                                    <Flame class="size-3.5" />
                                    {{ pet.current_streak }}d
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-3 text-right">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    class="rounded-xl text-xs font-bold"
                                    @click="openInspector(pet)"
                                >
                                    <Shield class="mr-1.5 size-3.5" />
                                    {{ $t('xpet.admin.listeners.inspect_btn') }}
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="lastPage > 1"
                class="flex items-center justify-between border-t border-border/80 bg-muted/20 px-4 py-3 text-xs"
            >
                <span class="text-muted-foreground">
                    {{
                        $t('xpet.admin.listeners.page_info', {
                            page: currentPage,
                            total: lastPage,
                            count: totalListeners,
                        })
                    }}
                </span>
                <div class="flex items-center gap-1">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="currentPage <= 1"
                        class="rounded-xl"
                        @click="fetchListeners(currentPage - 1)"
                    >
                        {{ $t('common.pagination.previous') }}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="currentPage >= lastPage"
                        class="rounded-xl"
                        @click="fetchListeners(currentPage + 1)"
                    >
                        {{ $t('common.pagination.next') }}
                    </Button>
                </div>
            </div>
        </Card>

        <!-- Live Companion Inspector Modal -->
        <XPetListenerInspectorModal
            v-model:open="showInspector"
            :pet="selectedPet"
            @saved="handleSaved"
        />
    </div>
</template>
