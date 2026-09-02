<script setup lang="ts">
import { Sparkles, PartyPopper, RotateCcw, Check } from '@lucide/vue';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import XPetFestiveDropModal from '@/pages/xpet/admin/modals/XPetFestiveDropModal.vue';

const { t } = useI18n();

const props = defineProps<{
    systemSettings: {
        enabled: boolean;
        default_bpm: number;
        honor_titles: Array<{ min_level: number; title: string }>;
    };
}>();

const isEnabled = ref(props.systemSettings.enabled);
const defaultBpm = ref(props.systemSettings.default_bpm || 110);
const honorTitles = ref<Array<{ min_level: number; title: string }>>(
    props.systemSettings.honor_titles?.length
        ? JSON.parse(JSON.stringify(props.systemSettings.honor_titles))
        : [
              { min_level: 20, title: 'Audiophile Legend' },
              { min_level: 15, title: 'Frequency Maestro' },
              { min_level: 10, title: 'Soundwave Artisan' },
              { min_level: 5, title: 'Frequency Scout' },
              { min_level: 1, title: 'Melody Novice' },
          ],
);

const showFestiveModal = ref(false);
const isSaving = ref(false);
const isSavedNotice = ref(false);
const isRecalculating = ref(false);
const recalcNotice = ref<string | null>(null);
const errorMessage = ref<string | null>(null);

let savedNoticeTimer: ReturnType<typeof setTimeout> | null = null;

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

async function handleSaveSettings() {
    isSaving.value = true;
    isSavedNotice.value = false;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/settings', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                enabled: isEnabled.value,
                default_bpm: defaultBpm.value,
                honor_titles: honorTitles.value,
            }),
        });

        if (res.ok) {
            isSavedNotice.value = true;

            if (savedNoticeTimer) {
                clearTimeout(savedNoticeTimer);
            }

            savedNoticeTimer = setTimeout(() => {
                isSavedNotice.value = false;
                savedNoticeTimer = null;
            }, 3000);
        } else {
            errorMessage.value = t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isSaving.value = false;
    }
}

async function handleRecalculate() {
    if (!confirm(t('xpet.admin.settings.recalc_confirm'))) {
        return;
    }

    isRecalculating.value = true;
    recalcNotice.value = null;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/recalculate', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        const json = await res.json();

        if (res.ok && json.status) {
            recalcNotice.value = json.message;
        } else {
            errorMessage.value = json.message || t('common.error');
        }
    } catch (e: any) {
        errorMessage.value = e.message || t('common.error');
    } finally {
        isRecalculating.value = false;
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
        <!-- Error Banner -->
        <div
            v-if="errorMessage"
            class="rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2.5 text-xs font-bold text-destructive"
        >
            {{ errorMessage }}
        </div>

        <!-- Live Operations / Festive Drop Banner -->
        <Card class="rounded-3xl border-border bg-amber-500/10 shadow-xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-2xl bg-amber-500/20 text-amber-500"
                    >
                        <PartyPopper class="size-5" />
                    </div>
                    <div>
                        <CardTitle
                            class="text-sm font-extrabold text-foreground"
                        >
                            {{
                                $t(
                                    'xpet.admin.settings.festive_operations_title',
                                )
                            }}
                        </CardTitle>
                        <CardDescription class="text-xs text-muted-foreground">
                            {{
                                $t(
                                    'xpet.admin.settings.festive_operations_desc',
                                )
                            }}
                        </CardDescription>
                    </div>
                </div>

                <Button
                    type="button"
                    class="rounded-2xl bg-amber-500 text-white shadow-xs hover:bg-amber-600"
                    @click="showFestiveModal = true"
                >
                    <Sparkles class="mr-1.5 size-3.5" />
                    {{ $t('xpet.admin.settings.launch_festive_drop') }}
                </Button>
            </CardHeader>
        </Card>

        <!-- General Engine Settings -->
        <Card class="rounded-3xl border-border bg-card/60 shadow-xs">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div>
                    <CardTitle class="text-sm font-extrabold text-foreground">
                        {{ $t('xpet.admin.settings.general_title') }}
                    </CardTitle>
                    <CardDescription class="text-xs text-muted-foreground">
                        {{ $t('xpet.admin.settings.general_desc') }}
                    </CardDescription>
                </div>

                <Button
                    type="button"
                    size="sm"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-xs hover:bg-primary/90"
                    :disabled="isSaving"
                    @click="handleSaveSettings"
                >
                    <Check class="mr-1.5 size-3.5" />
                    {{
                        isSavedNotice
                            ? $t('common.states.saved')
                            : $t('common.actions.save')
                    }}
                </Button>
            </CardHeader>

            <CardContent class="space-y-6 pt-2">
                <!-- System Enabled Toggle -->
                <div
                    class="flex items-center space-x-3 rounded-2xl border border-border bg-muted/20 p-4"
                >
                    <Checkbox
                        id="xpet_enabled_toggle"
                        :key="isEnabled ? 'enabled' : 'disabled'"
                        v-model:checked="isEnabled"
                    />
                    <Label
                        for="xpet_enabled_toggle"
                        class="cursor-pointer text-xs font-bold text-foreground"
                    >
                        {{ $t('xpet.admin.settings.enable_xpet_system') }}
                    </Label>
                </div>

                <!-- Neutral Groove BPM Slider -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.settings.neutral_bpm')
                        }}</Label>
                        <span class="text-xs font-black text-primary">{{
                            $t('xpet.admin.settings.bpm_value', {
                                bpm: defaultBpm,
                            })
                        }}</span>
                    </div>
                    <input
                        v-model.number="defaultBpm"
                        type="range"
                        min="80"
                        max="140"
                        step="5"
                        class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-muted accent-primary"
                    />
                    <p class="text-[11px] text-muted-foreground">
                        {{ $t('xpet.admin.settings.neutral_bpm_desc') }}
                    </p>
                </div>

                <!-- Honor Titles Matrix -->
                <div class="space-y-3">
                    <Label class="text-xs font-bold">{{
                        $t('xpet.admin.settings.honor_titles_title')
                    }}</Label>
                    <div class="space-y-2">
                        <div
                            v-for="(ht, idx) in honorTitles"
                            :key="idx"
                            class="flex items-center gap-3 rounded-2xl border border-border/60 bg-muted/20 p-3"
                        >
                            <div class="w-24">
                                <Label
                                    class="text-[10px] text-muted-foreground"
                                    >{{
                                        $t('xpet.admin.settings.min_level')
                                    }}</Label
                                >
                                <Input
                                    v-model.number="ht.min_level"
                                    type="number"
                                    min="1"
                                    class="h-8 rounded-xl text-xs font-bold"
                                />
                            </div>
                            <div class="flex-1">
                                <Label
                                    class="text-[10px] text-muted-foreground"
                                    >{{
                                        $t(
                                            'xpet.admin.settings.honor_title_label',
                                        )
                                    }}</Label
                                >
                                <Input
                                    v-model="ht.title"
                                    type="text"
                                    class="h-8 rounded-xl text-xs font-bold"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Level Recalculation Engine -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-muted/20 p-4"
                >
                    <div>
                        <div class="text-xs font-bold text-foreground">
                            {{ $t('xpet.admin.settings.sync_levels_title') }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ $t('xpet.admin.settings.sync_levels_desc') }}
                        </div>
                        <div
                            v-if="recalcNotice"
                            class="mt-1 text-xs font-bold text-emerald-500"
                        >
                            {{ recalcNotice }}
                        </div>
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="rounded-2xl text-xs font-bold"
                        :disabled="isRecalculating"
                        @click="handleRecalculate"
                    >
                        <RotateCcw class="mr-1.5 size-3.5" />
                        {{ $t('xpet.admin.settings.recalculate_now') }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Festive Drop Modal -->
        <XPetFestiveDropModal v-model:open="showFestiveModal" />
    </div>
</template>
