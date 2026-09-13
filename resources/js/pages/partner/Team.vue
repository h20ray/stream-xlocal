<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Shield, Trash2, UserPlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    inviteTeamMember as inviteManager,
    removeTeamMember as removeManager,
} from '@/actions/Modules/Radio/Http/Controllers/Partner/PartnerDashboardController';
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
    pivot?: {
        role: string;
    };
}

interface StationProps {
    id: number;
    name: string;
    managers?: Manager[];
}

defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
const page = usePage();

const authUserEmail = computed(
    () =>
        (page.props.auth as { user?: { email?: string } | null })?.user?.email,
);

const inviteForm = useForm<{
    email: string;
}>({
    email: '',
});

const submitInvite = () => {
    inviteForm.post(inviteManager.url(), {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset(),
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

    router.delete(removeManager.url({ manager: managerToRemove.value.id }), {
        preserveScroll: true,
        onSuccess: () => {
            isRemoveDialogOpen.value = false;
            managerToRemove.value = null;
        },
    });
};
</script>

<template>
    <Head :title="t('partner.nav.team')" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-white">
                    {{ t('partner.nav.team') }}
                </h2>
                <p class="text-sm text-white/50">
                    {{ t('partner.team.subtitle') }}
                </p>
            </div>
        </div>

        <Card class="border-white/5 bg-white/5 text-white backdrop-blur-md">
            <CardHeader>
                <CardTitle class="text-white">{{
                    t('partner.team.title')
                }}</CardTitle>
                <CardDescription class="text-white/40">
                    {{ t('partner.team.desc') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-3 sm:flex-row sm:items-start"
                    @submit.prevent="submitInvite"
                >
                    <div class="flex-1 space-y-1.5">
                        <Label for="invite-email" class="sr-only">{{
                            t('partner.team.email')
                        }}</Label>
                        <Input
                            id="invite-email"
                            v-model="inviteForm.email"
                            type="email"
                            required
                            autocomplete="email"
                            :placeholder="t('partner.team.email_placeholder')"
                            class="border-white/10 bg-white/5 text-white placeholder:text-white/30"
                        />
                        <InputError :message="inviteForm.errors.email" />
                    </div>
                    <Button
                        type="submit"
                        class="rounded-full bg-gradient-to-r from-purple-600 to-blue-600 px-5 py-2 text-sm font-semibold text-white transition-all hover:from-purple-500 hover:to-blue-500"
                        :disabled="inviteForm.processing"
                    >
                        <UserPlus class="mr-2 size-4" />
                        {{ t('partner.team.invite') }}
                    </Button>
                </form>

                <div class="mt-6 divide-y divide-white/5">
                    <div
                        v-for="manager in station.managers"
                        :key="manager.id"
                        class="flex items-center justify-between py-4 first:pt-0 last:pb-0"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-full bg-white/10"
                            >
                                <Shield class="size-5 text-purple-400" />
                            </div>
                            <div>
                                <div class="text-sm font-medium text-white">
                                    {{ manager.name }}
                                </div>
                                <div class="text-xs text-white/40">
                                    {{ manager.email }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white capitalize"
                            >
                                {{ manager.pivot?.role || 'editor' }}
                            </div>
                            <Button
                                v-if="manager.email !== authUserEmail"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-white/40 hover:bg-white/10 hover:text-red-400"
                                :aria-label="t('partner.team.remove')"
                                @click="confirmRemove(manager)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </div>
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
                        t('partner.team.remove_title')
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            t('partner.team.remove_confirm', {
                                name: managerToRemove?.name,
                                station: station.name,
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
                        {{ t('partner.team.remove') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
