<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/**
 * Confirmation dialog for destructive or irreversible actions; replaces
 * window.confirm so the prompt matches the app theme. The caller owns the
 * open state (v-model:open) and runs the action on `confirm`.
 */
withDefaults(
    defineProps<{
        title: string;
        description?: string;
        confirmLabel: string;
        destructive?: boolean;
    }>(),
    { description: undefined, destructive: true },
);

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{ confirm: [] }>();

// Emit before closing: callers often clear their pending item on close.
function confirm(): void {
    emit('confirm');
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline">
                        {{ $t('common.cancel') }}
                    </Button>
                </DialogClose>
                <Button
                    :variant="destructive ? 'destructive' : 'default'"
                    @click="confirm"
                >
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
