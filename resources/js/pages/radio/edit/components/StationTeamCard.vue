<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Mail, Trash2, UserPlus, Users, UserX } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    destroy as destroyMember,
    resendInvite,
    store as storeMember,
    update as updateMember,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/StationTeamController';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface TeamMember {
    id: number;
    name: string;
    email: string;
    access: string;
    pending: boolean;
}

const props = defineProps<{
    stationId: number;
    members: TeamMember[];
    accessLevels: string[];
}>();

const { t } = useI18n();

const form = useForm<{
    email: string;
    access: string;
    create_account: boolean;
}>({
    email: '',
    access: 'manager',
    create_account: false,
});

const submit = (createAccount = false) => {
    form.create_account = createAccount;
    form.post(storeMember.url({ id: props.stationId }), {
        preserveScroll: true,
        onSuccess: () => form.reset('email', 'create_account'),
    });
};

const cancelCreate = () => {
    form.clearErrors('create_account');
};

const changeAccess = (member: TeamMember, access: unknown) => {
    if (typeof access !== 'string' || access === member.access) {
        return;
    }

    router.put(
        updateMember.url({ id: props.stationId, user: member.id }),
        { access },
        { preserveScroll: true },
    );
};

const sendInvite = (member: TeamMember) => {
    router.post(
        resendInvite.url({ id: props.stationId, user: member.id }),
        {},
        { preserveScroll: true },
    );
};

const memberToRemove = ref<TeamMember | null>(null);
const isRemoveDialogOpen = ref(false);

const confirmRemove = (member: TeamMember) => {
    memberToRemove.value = member;
    isRemoveDialogOpen.value = true;
};

const executeRemove = () => {
    if (!memberToRemove.value) {
        return;
    }

    router.delete(
        destroyMember.url({
            id: props.stationId,
            user: memberToRemove.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                isRemoveDialogOpen.value = false;
                memberToRemove.value = null;
            },
        },
    );
};
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2 text-base font-semibold">
                <Users class="size-4" />
                {{ t('radio.stations.team_title') }}
            </CardTitle>
            <CardDescription>
                {{ t('radio.stations.team_desc') }}
            </CardDescription>
        </CardHeader>
        <CardContent class="space-y-4">
            <form class="space-y-2" @submit.prevent="submit()">
                <div class="space-y-1.5">
                    <Label for="team-email">{{
                        t('radio.stations.team_email')
                    }}</Label>
                    <Input
                        id="team-email"
                        v-model="form.email"
                        type="email"
                        required
                        :placeholder="
                            t('radio.stations.team_email_placeholder')
                        "
                        @input="cancelCreate"
                    />
                    <InputError :message="form.errors.email" />
                </div>
                <div class="flex gap-2">
                    <Select v-model="form.access">
                        <SelectTrigger
                            class="flex-1"
                            :aria-label="t('radio.stations.team_access')"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="level in accessLevels"
                                :key="level"
                                :value="level"
                            >
                                {{ t(`radio.stations.team_levels.${level}`) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <Button type="submit" :disabled="form.processing">
                        {{ t('radio.stations.team_add') }}
                    </Button>
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ t(`radio.stations.team_level_desc.${form.access}`) }}
                </p>
                <InputError :message="form.errors.access" />

                <div
                    v-if="form.errors.create_account"
                    class="space-y-2 rounded-md border border-amber-500/40 bg-amber-500/10 p-3"
                    role="alert"
                >
                    <p class="text-sm">{{ form.errors.create_account }}</p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            :disabled="form.processing"
                            @click="submit(true)"
                        >
                            <UserPlus class="size-4" />
                            {{ t('radio.stations.team_create_account') }}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="cancelCreate"
                        >
                            {{ t('common.actions.cancel') }}
                        </Button>
                    </div>
                </div>
            </form>

            <div v-if="members.length > 0" class="divide-y">
                <div
                    v-for="member in members"
                    :key="member.id"
                    class="space-y-2 py-2.5 first:pt-0 last:pb-0"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ member.name }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ member.email }}
                            </p>
                        </div>
                        <Badge
                            v-if="member.pending"
                            variant="outline"
                            class="shrink-0"
                        >
                            {{ t('radio.stations.team_pending') }}
                        </Badge>
                    </div>
                    <div class="flex items-center gap-1">
                        <Select
                            :model-value="member.access"
                            @update:model-value="
                                (value) => changeAccess(member, value)
                            "
                        >
                            <SelectTrigger
                                class="h-8 flex-1"
                                :aria-label="t('radio.stations.team_access')"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="level in accessLevels"
                                    :key="level"
                                    :value="level"
                                >
                                    {{
                                        t(`radio.stations.team_levels.${level}`)
                                    }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            v-if="member.pending"
                            variant="ghost"
                            size="icon"
                            class="size-8 text-muted-foreground"
                            :aria-label="t('radio.stations.team_resend')"
                            :title="t('radio.stations.team_resend')"
                            @click="sendInvite(member)"
                        >
                            <Mail class="size-4" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 text-muted-foreground hover:text-destructive"
                            :aria-label="t('radio.stations.team_remove')"
                            :title="t('radio.stations.team_remove')"
                            @click="confirmRemove(member)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground">
                {{ t('radio.stations.team_empty') }}
            </p>
        </CardContent>
    </Card>

    <Dialog
        :open="isRemoveDialogOpen"
        @update:open="(open: boolean) => (isRemoveDialogOpen = open)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ t('radio.stations.team_remove') }}</DialogTitle>
                <DialogDescription>
                    {{
                        t('radio.stations.team_remove_desc', {
                            name: memberToRemove?.name,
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
                    {{ t('radio.stations.team_remove') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
