<script setup lang="ts">
import { Shield, RotateCcw, Check, Eye, EyeOff } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { PET_STAGES } from '@/components/xpet/data/constants';
import XPet from '@/components/xpet/XPet.vue';
import { useXPetData } from '@/composables/xpet/useXPetData';

export interface ListenerPetRow {
    id: number;
    user_id: number;
    pet_name: string;
    custom_bubble: string | null;
    stage: string;
    level: number;
    total_exp: number;
    current_streak: number;
    longest_streak: number;
    special_title: string | null;
    is_hidden_from_garden: boolean;
    outfits: {
        skin: string;
        hat: string | null;
        emote: string | null;
    };
    unlocked_skins?: string[];
    user?: {
        id: number;
        name: string;
        email: string;
    };
}

const props = withDefaults(
    defineProps<{
        open?: boolean;
        pet?: ListenerPetRow | null;
    }>(),
    {
        open: false,
        pet: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'saved'): void;
}>();

const { skins } = useXPetData();

// Form editable states
const formName = ref('xPet');
const formBubble = ref('');
const formStage = ref('cat');
const formExp = ref(0);
const formStreak = ref(0);
const formTitle = ref('');
const formSkin = ref('Cat');
const formHidden = ref(false);

const { t } = useI18n();

const isSaving = ref(false);
const isResetting = ref(false);
const errorMessage = ref<string | null>(null);

let savedNoticeTimer: ReturnType<typeof setTimeout> | null = null;

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

watch(
    () => props.pet?.id,
    (id) => {
        const p = props.pet;

        if (id == null || !p) {
            return;
        }

        formName.value = p.pet_name || 'xPet';
        formBubble.value = p.custom_bubble || '';
        formStage.value = p.stage || 'cat';
        formExp.value = p.total_exp || 0;
        formStreak.value = p.current_streak || 0;
        formTitle.value = p.special_title || '';
        formSkin.value = p.outfits?.skin || 'Cat';
        formHidden.value = Boolean(p.is_hidden_from_garden);
        errorMessage.value = null;
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (savedNoticeTimer) {
        clearTimeout(savedNoticeTimer);
        savedNoticeTimer = null;
    }
});

async function handleSave() {
    if (!props.pet) {
        return;
    }

    isSaving.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch(`/admin/xpet/listeners/${props.pet.id}`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                pet_name: formName.value,
                custom_bubble: formBubble.value || null,
                stage: formStage.value,
                total_exp: formExp.value,
                current_streak: formStreak.value,
                special_title: formTitle.value || null,
                skin: formSkin.value,
                is_hidden_from_garden: formHidden.value,
            }),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            emit('saved');
            emit('update:open', false);
        } else {
            errorMessage.value =
                json.message || t('xpet.admin.inspector.error_save');
        }
    } catch (e: any) {
        errorMessage.value =
            e.message || t('xpet.admin.inspector.error_network');
    } finally {
        isSaving.value = false;
    }
}

async function handleReset() {
    if (!props.pet) {
        return;
    }

    if (!confirm(t('xpet.admin.inspector.reset_confirm'))) {
        return;
    }

    isResetting.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch(`/admin/xpet/listeners/${props.pet.id}/reset`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        const json = await res.json();

        if (res.ok && json.status) {
            emit('saved');
            emit('update:open', false);
        } else {
            errorMessage.value =
                json.message || t('xpet.admin.inspector.error_reset');
        }
    } catch (e: any) {
        errorMessage.value =
            e.message || t('xpet.admin.inspector.error_network');
    } finally {
        isResetting.value = false;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="max-w-3xl overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <!-- Header -->
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-2xl bg-primary/15 text-primary"
                    >
                        <Shield class="size-5" />
                    </div>
                    <div>
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{ $t('xpet.admin.inspector.title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ pet?.user?.name }} ({{ pet?.user?.email }})
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <!-- Error Banner -->
            <div
                v-if="errorMessage"
                class="mx-6 mt-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <!-- Body Grid -->
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-12">
                <!-- Left: Live Preview Avatar -->
                <div
                    class="flex flex-col items-center justify-center rounded-3xl border border-border bg-muted/20 p-4 md:col-span-4"
                >
                    <div class="relative flex items-center justify-center">
                        <XPet
                            :skin="formSkin"
                            :hat="pet?.outfits?.hat || null"
                            :emote="pet?.outfits?.emote || null"
                            :size="150"
                            :bob="true"
                            :interactive="true"
                        />
                    </div>
                    <div class="mt-3 text-center">
                        <h5 class="text-xs font-black text-foreground">
                            {{ formSkin }}
                        </h5>
                        <p class="text-[10px] font-bold text-primary uppercase">
                            {{
                                $t('xpet.admin.inspector.stage_label', {
                                    stage: formStage,
                                })
                            }}
                        </p>
                    </div>

                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        class="mt-4 w-full rounded-2xl text-xs font-bold"
                        :disabled="isResetting"
                        @click="handleReset"
                    >
                        <RotateCcw class="mr-1.5 size-3.5" />
                        {{ $t('xpet.admin.inspector.emergency_reset') }}
                    </Button>
                </div>

                <!-- Right: Form Modifiers -->
                <div class="space-y-4 md:col-span-8">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <!-- Pet Name -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.pet_name')
                            }}</Label>
                            <Input
                                v-model="formName"
                                type="text"
                                class="rounded-2xl"
                            />
                        </div>

                        <!-- Special Title -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.special_title')
                            }}</Label>
                            <Input
                                v-model="formTitle"
                                type="text"
                                :placeholder="
                                    $t('xpet.admin.inspector.title_placeholder')
                                "
                                class="rounded-2xl"
                            />
                        </div>

                        <!-- Evolution Stage -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.evolution_stage')
                            }}</Label>
                            <Select v-model="formStage">
                                <SelectTrigger class="w-full rounded-2xl">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent class="rounded-2xl">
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

                        <!-- Equipped Skin -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.equipped_skin')
                            }}</Label>
                            <Select v-model="formSkin">
                                <SelectTrigger class="w-full rounded-2xl">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent class="max-h-56 rounded-2xl">
                                    <SelectItem
                                        v-for="s in skins"
                                        :key="s.name"
                                        :value="s.name"
                                    >
                                        {{ s.displayName }} ({{ s.rarity }})
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <!-- Sonic Total EXP -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.total_exp')
                            }}</Label>
                            <Input
                                v-model.number="formExp"
                                type="number"
                                min="0"
                                class="rounded-2xl"
                            />
                        </div>

                        <!-- Current Streak Days -->
                        <div class="space-y-1.5">
                            <Label class="text-xs font-bold">{{
                                $t('xpet.admin.inspector.streak_days')
                            }}</Label>
                            <Input
                                v-model.number="formStreak"
                                type="number"
                                min="0"
                                class="rounded-2xl"
                            />
                        </div>
                    </div>

                    <!-- Custom Bubble -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.inspector.custom_bubble')
                        }}</Label>
                        <Input
                            v-model="formBubble"
                            type="text"
                            maxlength="35"
                            class="rounded-2xl"
                        />
                    </div>

                    <!-- Garden Visibility Toggle -->
                    <div
                        class="flex items-center justify-between rounded-2xl border border-border bg-muted/20 p-3"
                    >
                        <div>
                            <div class="text-xs font-bold text-foreground">
                                {{
                                    $t('xpet.admin.inspector.hide_from_garden')
                                }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                {{
                                    $t(
                                        'xpet.admin.inspector.hide_from_garden_desc',
                                    )
                                }}
                            </div>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            :variant="formHidden ? 'destructive' : 'outline'"
                            class="rounded-xl text-xs font-bold"
                            @click="formHidden = !formHidden"
                        >
                            <EyeOff v-if="formHidden" class="mr-1.5 size-3.5" />
                            <Eye v-else class="mr-1.5 size-3.5" />
                            {{
                                formHidden
                                    ? $t(
                                          'xpet.admin.inspector.visibility_hidden',
                                      )
                                    : $t(
                                          'xpet.admin.inspector.visibility_visible',
                                      )
                            }}
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <DialogFooter class="border-t border-border bg-muted/20 p-4">
                <Button
                    type="button"
                    variant="outline"
                    class="rounded-2xl"
                    @click="$emit('update:open', false)"
                >
                    {{ $t('common.actions.cancel') }}
                </Button>
                <Button
                    type="button"
                    class="rounded-2xl bg-primary text-primary-foreground shadow-md hover:bg-primary/90"
                    :disabled="isSaving"
                    @click="handleSave"
                >
                    <Check class="mr-1.5 size-4" />
                    {{ $t('common.actions.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
