<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    BarChart3,
    Users,
    Shirt,
    Radio,
    Settings,
    RotateCcw,
} from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import TabCosmetics from '@/pages/xpet/admin/tabs/TabCosmetics.vue';
import TabListeners from '@/pages/xpet/admin/tabs/TabListeners.vue';
import TabOverview from '@/pages/xpet/admin/tabs/TabOverview.vue';
import TabQuests from '@/pages/xpet/admin/tabs/TabQuests.vue';
import TabSettings from '@/pages/xpet/admin/tabs/TabSettings.vue';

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
    <Head :title="$t('xpet.admin.title')" />

    <div class="space-y-6 p-6">
        <!-- Header with Title & Top-Right Refresh Action -->
        <div class="flex items-center justify-between">
            <div>
                <h1
                    class="text-2xl font-bold tracking-tight text-foreground sm:text-3xl"
                >
                    {{ $t('xpet.admin.title') }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ $t('xpet.admin.subtitle') }}
                </p>
            </div>

            <Button
                type="button"
                variant="outline"
                size="sm"
                class="gap-1.5"
                :disabled="isRefreshing"
                @click="handleRefreshStats"
            >
                <RotateCcw
                    class="size-3.5"
                    :class="{ 'animate-spin': isRefreshing }"
                />
                {{ $t('common.actions.refresh') }}
            </Button>
        </div>

        <!-- Master Sub-navigation Bar -->
        <div
            class="flex items-center gap-1.5 overflow-x-auto border-b border-border/80 pb-2"
        >
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'overview' ? 'default' : 'ghost'"
                class="h-8 gap-1.5 text-xs font-semibold"
                @click="activeTab = 'overview'"
            >
                <BarChart3 class="size-3.5" />
                {{ $t('xpet.admin.tabs.overview') }}
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'listeners' ? 'default' : 'ghost'"
                class="h-8 gap-1.5 text-xs font-semibold"
                @click="activeTab = 'listeners'"
            >
                <Users class="size-3.5" />
                {{ $t('xpet.admin.tabs.listeners') }}
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'cosmetics' ? 'default' : 'ghost'"
                class="h-8 gap-1.5 text-xs font-semibold"
                @click="activeTab = 'cosmetics'"
            >
                <Shirt class="size-3.5" />
                {{ $t('xpet.admin.tabs.cosmetics') }}
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'quests' ? 'default' : 'ghost'"
                class="h-8 gap-1.5 text-xs font-semibold"
                @click="activeTab = 'quests'"
            >
                <Radio class="size-3.5" />
                {{ $t('xpet.admin.tabs.quests') }}
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'settings' ? 'default' : 'ghost'"
                class="h-8 gap-1.5 text-xs font-semibold"
                @click="activeTab = 'settings'"
            >
                <Settings class="size-3.5" />
                {{ $t('xpet.admin.tabs.settings') }}
            </Button>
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
</template>
