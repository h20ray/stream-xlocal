<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ShieldPlus, Trash2, UserX } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    attachManager,
    detachManager,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/XLocalStationController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Manager {
    id: number;
    name: string;
    email: string;
}

const props = defineProps<{
    stationId: number;
    managers: Manager[];
}>();

const { t } = useI18n();

const form = useForm<{
    email: string;
}>({
    email: '',
});

const submitInvite = () => {
    form.post(attachManager.url({ id: props.stationId }), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const managerToRemove = ref<Manager | null>(null);
const isRemoveDialogOpen = ref(false);

const confirmRemove = (manager: Manager) => {
    managerToRemove.value = manager;
    isRemoveDialogOpen.value = true;
};

const executeRemove = () => {
    if (!managerToRemove.value) {
        return;
    }

    router.delete(
        detachManager.url({
            id: props.stationId,
            userId: managerToRemove.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                isRemoveDialogOpen.value = false;
                managerToRemove.value = null;
            },
        },
    );
};
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <ShieldPlus class="size-4" />
                {{ t('radio.stations.managers_title') }}
            </CardTitle>
            <CardDescription>
                {{ t('radio.stations.managers_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
            <form class="flex gap-2" @submit.prevent="submitInvite">
                <div class="flex-1 space-y-1.5">
                    <Label for="manager-email" class="sr-only">{{
                        t('radio.stations.manager_email')
                    }}</Label>
                    <Input
                        id="manager-email"
                        v-model="form.email"
                        type="email"
                        required
                        :placeholder="
                            t('radio.stations.manager_email_placeholder')
                        "
                    />
                    <InputError :message="form.errors.email" />
                </div>
                <Button type="submit" :disabled="form.processing">
                    {{ t('radio.stations.manager_add') }}
                </Button>
            </form>

            <div v-if="managers.length > 0" class="divide-y">
                <div
                    v-for="manager in managers"
                    :key="manager.id"
                    class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-foreground">
                            {{ manager.name }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ manager.email }}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8 text-muted-foreground hover:text-destructive"
                        :aria-label="t('radio.stations.manager_remove')"
                        @click="confirmRemove(manager)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">
                {{ t('radio.stations.managers_empty') }}
            </p>
        </CardContent>
    </Card>

    <!-- Remove manager confirmation -->
    <Dialog
        :open="isRemoveDialogOpen"
        @update:open="(open: boolean) => (isRemoveDialogOpen = open)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    t('radio.stations.manager_remove_title')
                }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('radio.stations.manager_remove_desc', {
                            name: managerToRemove?.name,
                        })
                    }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <DialogClose as-child>
                    <Button variant="outline">
                        {{ t('common.actions.cancel') }}
                    </Button>
                </DialogClose>
                <Button variant="destructive" @click="executeRemove">
                    <UserX class="size-4" />
                    {{ t('radio.stations.manager_remove') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
