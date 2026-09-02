<script setup lang="ts">
import { Sparkles, PartyPopper } from '@lucide/vue';
import { ref } from 'vue';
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

withDefaults(
    defineProps<{
        open?: boolean;
    }>(),
    {
        open: false,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'dropped'): void;
}>();

const bonusExp = ref(100);
const bonusCoins = ref(50);
const announcement = ref('');

const isDropping = ref(false);
const errorMessage = ref<string | null>(null);

function getCsrfToken(): string {
    return (
        (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content ?? ''
    );
}

async function handleDrop() {
    isDropping.value = true;
    errorMessage.value = null;

    try {
        const res = await fetch('/admin/xpet/award-all', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                bonus_exp: bonusExp.value,
                bonus_coins: bonusCoins.value,
                announcement: announcement.value || null,
            }),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            emit('dropped');
            emit('update:open', false);
        } else {
            errorMessage.value = json.message || 'Drop failed';
        }
    } catch (e: any) {
        errorMessage.value = e.message || 'Network error';
    } finally {
        isDropping.value = false;
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => $emit('update:open', val)">
        <DialogContent
            class="max-w-md overflow-hidden rounded-3xl border-border bg-card p-0 shadow-2xl"
        >
            <DialogHeader class="border-b border-border bg-muted/20 px-6 py-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 items-center justify-center rounded-xl bg-amber-500/15 text-amber-500"
                    >
                        <PartyPopper class="size-5" />
                    </div>
                    <div>
                        <DialogTitle
                            class="text-base font-extrabold text-foreground"
                        >
                            {{ $t('xpet.admin.settings.festive_drop_title') }}
                        </DialogTitle>
                        <DialogDescription
                            class="text-xs text-muted-foreground"
                        >
                            {{ $t('xpet.admin.settings.festive_drop_desc') }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div
                v-if="errorMessage"
                class="mx-6 mt-4 rounded-2xl border border-destructive/30 bg-destructive/10 px-4 py-2 text-xs font-bold text-destructive"
            >
                {{ errorMessage }}
            </div>

            <div class="space-y-4 p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.settings.bonus_exp')
                        }}</Label>
                        <Input
                            v-model.number="bonusExp"
                            type="number"
                            min="0"
                            class="rounded-2xl"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label class="text-xs font-bold">{{
                            $t('xpet.admin.settings.bonus_coins')
                        }}</Label>
                        <Input
                            v-model.number="bonusCoins"
                            type="number"
                            min="0"
                            class="rounded-2xl"
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label class="text-xs font-bold">{{
                        $t('xpet.admin.settings.drop_announcement')
                    }}</Label>
                    <Input
                        v-model="announcement"
                        type="text"
                        placeholder="e.g. Weekend Festival Celebration!"
                        class="rounded-2xl"
                    />
                </div>
            </div>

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
                    class="rounded-2xl bg-amber-500 text-white shadow-md hover:bg-amber-600"
                    :disabled="
                        isDropping || (bonusExp === 0 && bonusCoins === 0)
                    "
                    @click="handleDrop"
                >
                    <Sparkles class="mr-1.5 size-4" />
                    {{ $t('xpet.admin.settings.execute_drop') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
