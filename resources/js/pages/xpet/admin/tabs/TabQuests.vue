<script setup lang="ts">
import { Radio, Check } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardHeader,
    CardTitle,
    CardDescription,
    CardContent,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const { t } = useI18n();

const props = defineProps<{
    questConfig: {
        daily_listening_target_seconds: number;
        daily_listening_reward_coins: number;
        daily_listening_reward_exp: number;
    };
}>();

const targetMinutes = ref(
    Math.round(props.questConfig.daily_listening_target_seconds / 60),
);
const rewardCoins = ref(props.questConfig.daily_listening_reward_coins);
const rewardExp = ref(props.questConfig.daily_listening_reward_exp);

const isSaving = ref(false);
const isSavedNotice = ref(false);
const errorMessage = ref<string | null>(null);

let savedNoticeTimer: ReturnType<typeof setTimeout> | null = null;

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

async function handleSave() {
    isSaving.value = true;
    isSavedNotice.value = false;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/quests', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                daily_listening_target_seconds: targetMinutes.value * 60,
                daily_listening_reward_coins: rewardCoins.value,
                daily_listening_reward_exp: rewardExp.value,
            }),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            isSavedNotice.value = true;

            if (savedNoticeTimer) {
                clearTimeout(savedNoticeTimer);
            }

            savedNoticeTimer = setTimeout(() => {
                isSavedNotice.value = false;
                savedNoticeTimer = null;
            }, 3000);
        } else {
            errorMessage.value = json.message || t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isSaving.value = false;
    }
}

onBeforeUnmount(() => {
    if (savedNoticeTimer) {
        clearTimeout(savedNoticeTimer);
        savedNoticeTimer = null;
    }
});
</script>

<template>
    <div class="space-y-6">
        <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-2xl bg-primary/15 text-primary"
                    >
                        <Radio class="size-5" />
                    </div>
                    <div>
                        <CardTitle
                            class="text-sm font-extrabold text-foreground"
                        >
                            {{ $t('xpet.admin.quests.daily_title') }}
                        </CardTitle>
                        <CardDescription class="text-xs text-muted-foreground">
                            {{ $t('xpet.admin.quests.daily_desc') }}
                        </CardDescription>
                    </div>
                </div>

                <Button
                    type="button"
                    size="sm"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-xs hover:bg-primary/90"
                    :disabled="isSaving"
                    @click="handleSave"
                >
                    <Check class="mr-1.5 size-3.5" />
                    {{
                        isSavedNotice
                            ? $t('common.states.saved')
                            : $t('common.actions.save')
                    }}
                </Button>
            </CardHeader>

            <div
                v-if="errorMessage"
                class="mx-6 mt-2 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <CardContent class="space-y-4 pt-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <!-- Daily Target Minutes -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.quests.target_minutes')
                        }}</Label>
                        <Input
                            v-model.number="targetMinutes"
                            type="number"
                            min="1"
                            max="1440"
                            class="rounded-2xl"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{ $t('xpet.admin.quests.target_minutes_hint') }}
                        </p>
                    </div>

                    <!-- Daily Reward Coins -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.quests.reward_coins')
                        }}</Label>
                        <Input
                            v-model.number="rewardCoins"
                            type="number"
                            min="1"
                            class="rounded-2xl"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{ $t('xpet.admin.quests.reward_coins_hint') }}
                        </p>
                    </div>

                    <!-- Daily Reward EXP -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.quests.reward_exp')
                        }}</Label>
                        <Input
                            v-model.number="rewardExp"
                            type="number"
                            min="1"
                            class="rounded-2xl"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            {{ $t('xpet.admin.quests.reward_exp_hint') }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
