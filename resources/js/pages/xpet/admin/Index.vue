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
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import AdminTabNav from '@/components/AdminTabNav.vue';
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

const { t } = useI18n();

const tabs = [
    { id: 'overview', label: t('xpet.admin.tabs.overview'), icon: BarChart3 },
    { id: 'listeners', label: t('xpet.admin.tabs.listeners'), icon: Users },
    { id: 'cosmetics', label: t('xpet.admin.tabs.cosmetics'), icon: Shirt },
    { id: 'quests', label: t('xpet.admin.tabs.quests'), icon: Radio },
    { id: 'settings', label: t('xpet.admin.tabs.settings'), icon: Settings },
];

function setActiveTab(id: string) {
    activeTab.value = id as typeof activeTab.value;
}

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
    } catch {
        toast.error(t('common.error'));
    } finally {
        isRefreshing.value = false;
    }
}
</script>

<template>
    <Head :title="$t('xpet.admin.title')" />

    <div class="space-y-6 p-6">
        <!-- Header with Title & Top-Right Refresh Action -->
        <AdminPageHeader
            :title="$t('xpet.admin.title')"
            :description="$t('xpet.admin.subtitle')"
        >
            <template #actions>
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
            </template>
        </AdminPageHeader>

        <!-- Master Sub-navigation Bar -->
        <div class="border-b border-border/80 pb-2">
            <AdminTabNav
                :tabs="tabs"
                :active="activeTab"
                @change="setActiveTab"
            />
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
