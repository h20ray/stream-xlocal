<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Save } from '@lucide/vue';
import { computed } from 'vue';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Button } from '@/components/ui/button';
import CardCardEconomy from '@/pages/reward/admin/settings/CardCardEconomy.vue';
import CardCoinRewards from '@/pages/reward/admin/settings/CardCoinRewards.vue';
import CardHappyHour from '@/pages/reward/admin/settings/CardHappyHour.vue';
import CardMultipliers from '@/pages/reward/admin/settings/CardMultipliers.vue';
import CardTimers from '@/pages/reward/admin/settings/CardTimers.vue';

type SettingsProps = {
    settings: {
        points_per_minute: number;
        xp_per_minute: number;
        coins_per_chunk: number;
        max_daily_listening_coins: number;
        happy_hour_enabled: boolean;
        happy_hour_start: string;
        happy_hour_end: string;
        happy_hour_multiplier: number;
        reward_interval_seconds: number;
        heartbeat_interval_seconds: number;
        max_heartbeat_delta_seconds: number;
        session_expiration_seconds: number;
        min_streak_qualifying_seconds: number;
        max_daily_eligible_seconds: number;
        ptcg_daily_claim_bonus: number;
        ptcg_pack_cost: number;
    };
};

const props = defineProps<SettingsProps>();

const page = usePage();
const isPtcgPluginEnabled = computed(
    () =>
        (page.props.siteSettings as { ptcg_plugin_enabled?: boolean })
            ?.ptcg_plugin_enabled ?? true,
);

const form = useForm({
    points_per_minute: props.settings.points_per_minute,
    xp_per_minute: props.settings.xp_per_minute,
    coins_per_chunk: props.settings.coins_per_chunk,
    max_daily_listening_coins: props.settings.max_daily_listening_coins,
    happy_hour_enabled: props.settings.happy_hour_enabled,
    happy_hour_start: props.settings.happy_hour_start,
    happy_hour_end: props.settings.happy_hour_end,
    happy_hour_multiplier: props.settings.happy_hour_multiplier,
    reward_interval_seconds: props.settings.reward_interval_seconds,
    heartbeat_interval_seconds: props.settings.heartbeat_interval_seconds,
    max_heartbeat_delta_seconds: props.settings.max_heartbeat_delta_seconds,
    session_expiration_seconds: props.settings.session_expiration_seconds,
    min_streak_qualifying_seconds: props.settings.min_streak_qualifying_seconds,
    max_daily_eligible_seconds: props.settings.max_daily_eligible_seconds,
    ptcg_daily_claim_bonus: props.settings.ptcg_daily_claim_bonus,
    ptcg_pack_cost: props.settings.ptcg_pack_cost,
});

function submit(): void {
    form.post('/admin/reward/settings', {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="$t('rewards.admin.settings_title')" />

    <form @submit.prevent="submit" class="space-y-6 p-6">
        <!-- Header with Title & Top-Right Unified Action -->
        <AdminPageHeader
            :title="$t('rewards.admin.settings_title')"
            :description="$t('rewards.admin.settings_desc')"
        >
            <template #actions>
                <Button type="submit" :disabled="form.processing">
                    <Save class="mr-2 size-4" />
                    {{ $t('radio.settings.save_settings') }}
                </Button>
            </template>
        </AdminPageHeader>

        <CardMultipliers :form="form" />
        <CardCoinRewards :form="form" />
        <CardHappyHour :form="form" />
        <CardTimers :form="form" />
        <CardCardEconomy v-if="isPtcgPluginEnabled" :form="form" />
    </form>
</template>
