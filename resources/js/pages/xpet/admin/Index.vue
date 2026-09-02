<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Sparkles,
    BarChart3,
    Users,
    Shirt,
    Radio,
    Settings,
    RotateCcw,
} from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import TabCosmetics from '@/pages/xpet/admin/tabs/TabCosmetics.vue';
import TabListeners from '@/pages/xpet/admin/tabs/TabListeners.vue';
import TabOverview from '@/pages/xpet/admin/tabs/TabOverview.vue';
import TabQuests from '@/pages/xpet/admin/tabs/TabQuests.vue';
import TabSettings from '@/pages/xpet/admin/tabs/TabSettings.vue';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'xPet Companion', href: '/admin/xpet' },
];

const props = defineProps<{
    initialStats: Record<string, any>;
    gachaConfig: {
        prices: Record<string, number>;
        refunds: Record<string, number>;
    };
    questConfig: {
        daily_listening_target_seconds: number;
        daily_listening_reward_coins: number;
        daily_listening_reward_exp: number;
    };
    systemSettings: {
        enabled: boolean;
        default_bpm: number;
        honor_titles: Array<{ min_level: number; title: string }>;
    };
}>();

const activeTab = ref<
    'overview' | 'listeners' | 'cosmetics' | 'quests' | 'settings'
>('overview');
const liveStats = ref(props.initialStats);
const isRefreshing = ref(false);

async function handleRefreshStats() {
    isRefreshing.value = true;

    try {
        const res = await fetch('/admin/xpet/overview', {
            headers: { Accept: 'application/json' },
        });

        if (res.ok) {
            const json = await res.json();

            if (json.status) {
                liveStats.value = json.data;
            }
        }
    } finally {
        isRefreshing.value = false;
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="$t('xpet.admin.title')" />

        <div class="space-y-6 p-6">
            <!-- Header with Title & Top-Right Refresh Action -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-11 items-center justify-center rounded-2xl bg-primary/15 text-primary shadow-xs"
                    >
                        <Sparkles class="size-6" />
                    </div>
                    <div>
                        <h1 class="text-xl font-black text-foreground">
                            {{ $t('xpet.admin.title') }}
                        </h1>
                        <p class="text-xs text-muted-foreground">
                            {{ $t('xpet.admin.subtitle') }}
                        </p>
                    </div>
                </div>

                <Button
                    type="button"
                    variant="outline"
                    class="rounded-2xl shadow-xs"
                    :disabled="isRefreshing"
                    @click="handleRefreshStats"
                >
                    <RotateCcw
                        class="mr-1.5 size-3.5"
                        :class="{ 'animate-spin': isRefreshing }"
                    />
                    {{ $t('common.actions.refresh') }}
                </Button>
            </div>

            <!-- Master Sub-navigation Bar -->
            <div
                class="flex items-center gap-2 overflow-x-auto rounded-2xl border border-border bg-card/60 p-1.5"
            >
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap transition-all"
                    :class="
                        activeTab === 'overview'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'overview'"
                >
                    <BarChart3 class="size-4" />
                    {{ $t('xpet.admin.tabs.overview') }}
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap transition-all"
                    :class="
                        activeTab === 'listeners'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'listeners'"
                >
                    <Users class="size-4" />
                    {{ $t('xpet.admin.tabs.listeners') }}
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap transition-all"
                    :class="
                        activeTab === 'cosmetics'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'cosmetics'"
                >
                    <Shirt class="size-4" />
                    {{ $t('xpet.admin.tabs.cosmetics') }}
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap transition-all"
                    :class="
                        activeTab === 'quests'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'quests'"
                >
                    <Radio class="size-4" />
                    {{ $t('xpet.admin.tabs.quests') }}
                </button>
                <button
                    type="button"
                    class="flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold whitespace-nowrap transition-all"
                    :class="
                        activeTab === 'settings'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'settings'"
                >
                    <Settings class="size-4" />
                    {{ $t('xpet.admin.tabs.settings') }}
                </button>
            </div>

            <!-- Tab Panels -->
            <TabOverview v-if="activeTab === 'overview'" :stats="liveStats" />
            <TabListeners v-else-if="activeTab === 'listeners'" />
            <TabCosmetics
                v-else-if="activeTab === 'cosmetics'"
                :gacha-config="gachaConfig"
            />
            <TabQuests
                v-else-if="activeTab === 'quests'"
                :quest-config="questConfig"
            />
            <TabSettings
                v-else-if="activeTab === 'settings'"
                :system-settings="systemSettings"
            />
        </div>
    </AppLayout>
</template>
