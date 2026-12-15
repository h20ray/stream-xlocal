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
import { Badge } from '@/components/ui/badge';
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

const props = defineProps<{
    station: StationProps;
}>();

const { t } = useI18n();
const page = usePage();

const authUserEmail = computed(
    () =>
        (page.props.auth as { user?: { email?: string } | null })?.user?.email,
);

const inviteForm = useForm<{
    station_id: number;
    email: string;
}>({
    station_id: props.station.id,
    email: '',
});

const submitInvite = () => {
    inviteForm.post(inviteManager.url(), {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset('email'),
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
                <h2 class="text-2xl font-bold tracking-tight">
                    {{ t('partner.nav.team') }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ t('partner.team.subtitle') }}
                </p>
            </div>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>{{ t('partner.team.title') }}</CardTitle>
                <CardDescription>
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
                        />
                        <InputError :message="inviteForm.errors.email" />
                    </div>
                    <Button type="submit" :disabled="inviteForm.processing">
                        <UserPlus class="mr-2 size-4" />
                        {{ t('partner.team.invite') }}
                    </Button>
                </form>

                <div class="mt-6 divide-y">
                    <div
                        v-for="manager in station.managers"
                        :key="manager.id"
                        class="flex items-center justify-between py-4 first:pt-0 last:pb-0"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-full bg-muted"
                            >
                                <Shield class="size-5 text-primary" />
                            </div>
                            <div>
                                <div class="text-sm font-medium">
                                    {{ manager.name }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ manager.email }}
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Badge variant="secondary" class="capitalize">
                                {{ manager.pivot?.role || 'editor' }}
                            </Badge>
                            <Button
                                v-if="manager.email !== authUserEmail"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-muted-foreground hover:text-destructive"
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
