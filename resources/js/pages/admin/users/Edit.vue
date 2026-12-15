<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Shield } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import AdminPageHeader from '@/components/AdminPageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, update } from '@/routes/admin/users';
import StationAssignmentCard from './components/StationAssignmentCard.vue';
import type { StationOption } from './components/StationAssignmentCard.vue';

interface RoleOption {
    value: string;
    label: string;
}

interface UserEditItem {
    id: number;
    name: string;
    email: string;
    role: string;
    email_verified: boolean;
    created_at: string | null;
    is_current_user: boolean;
    managed_station_ids: number[];
    owned_station_ids: number[];
}

interface Props {
    user: UserEditItem;
    roles: RoleOption[];
    stations: StationOption[];
    backUrl?: string;
}

const props = defineProps<Props>();
const { t } = useI18n();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    password: '',
    password_confirmation: '',
    email_verified: props.user.email_verified,
    managed_station_ids: [...(props.user.managed_station_ids ?? [])],
});

const submit = () => {
    form.put(update.url({ user: props.user.id }));
};
</script>

<template>
    <div>
        <Head :title="t('users.edit_user')" />

        <div class="space-y-6 p-6">
            <!-- Header Section with Top-Right Action -->
            <AdminPageHeader
                :title="t('users.edit_user')"
                :description="`${props.user.name} (${props.user.email})`"
            >
                <template #title-extra>
                    <Badge
                        v-if="props.user.is_current_user"
                        variant="outline"
                        >{{ t('users.you') }}</Badge
                    >
                </template>
                <template #actions>
                    <Button as-child variant="outline" class="shadow-sm">
                        <Link :href="props.backUrl || index.url()">
                            <ArrowLeft class="mr-2 size-4" />
                            {{ t('users.back') }}
                        </Link>
                    </Button>
                    <Button
                        :disabled="form.processing"
                        @click="submit"
                        class="shadow-sm"
                    >
                        <Check class="mr-2 size-4" />
                        {{
                            form.processing
                                ? $t('common.states.saving')
                                : t('users.save_changes')
                        }}
                    </Button>
                </template>
            </AdminPageHeader>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Account Details -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            t('users.account_details')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <div class="grid gap-2">
                            <Label for="name">{{ t('users.name') }}</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                type="text"
                                :placeholder="t('users.name_placeholder')"
                                required
                            />
                            <span
                                v-if="form.errors.name"
                                class="text-xs font-medium text-destructive"
                            >
                                {{ form.errors.name }}
                            </span>
                        </div>

                        <div class="grid gap-2">
                            <Label for="email">{{ t('users.email') }}</Label>
                            <Input
                                id="email"
                                v-model="form.email"
                                type="email"
                                :placeholder="t('users.email_placeholder')"
                                required
                            />
                            <span
                                v-if="form.errors.email"
                                class="text-xs font-medium text-destructive"
                            >
                                {{ form.errors.email }}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Role Selection -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            t('users.role')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <button
                                v-for="r in props.roles"
                                :key="r.value"
                                type="button"
                                :disabled="props.user.is_current_user"
                                @click="form.role = r.value"
                                :class="[
                                    'flex flex-col items-start gap-2 rounded-lg border p-4 text-left transition-all hover:bg-neutral-50 dark:hover:bg-neutral-900',
                                    form.role === r.value
                                        ? 'border-primary bg-neutral-50/50 ring-2 ring-primary/20 dark:bg-neutral-900/50'
                                        : 'border-muted',
                                    props.user.is_current_user
                                        ? 'cursor-not-allowed opacity-60'
                                        : 'cursor-pointer',
                                ]"
                            >
                                <div class="flex items-center gap-2">
                                    <Shield class="size-4 text-primary" />
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ t(`users.roles.${r.value}`) }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ t(`users.role_${r.value}_desc`) }}
                                </p>
                            </button>
                        </div>
                        <p
                            v-if="props.user.is_current_user"
                            class="text-xs text-muted-foreground italic"
                        >
                            {{ t('users.cannot_change_own_role') }}
                        </p>
                        <span
                            v-if="form.errors.role"
                            class="text-xs font-medium text-destructive"
                        >
                            {{ form.errors.role }}
                        </span>
                    </CardContent>
                </Card>

                <StationAssignmentCard
                    v-if="form.role === 'radio_manager'"
                    v-model="form.managed_station_ids"
                    :stations="props.stations"
                    :owned-station-ids="props.user.owned_station_ids"
                    :error="form.errors.managed_station_ids"
                />

                <!-- Password & Verification Security -->
                <Card class="border-border bg-card shadow-sm">
                    <CardHeader class="border-b">
                        <CardTitle class="text-lg font-semibold">{{
                            t('users.password')
                        }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="password">{{
                                    t('users.password')
                                }}</Label>
                                <Input
                                    id="password"
                                    v-model="form.password"
                                    type="password"
                                    :placeholder="
                                        t('users.password_placeholder')
                                    "
                                />
                                <p class="text-xs text-muted-foreground">
                                    {{ t('users.change_password_hint') }}
                                </p>
                                <span
                                    v-if="form.errors.password"
                                    class="text-xs font-medium text-destructive"
                                >
                                    {{ form.errors.password }}
                                </span>
                            </div>

                            <div class="grid gap-2">
                                <Label for="password_confirmation">{{
                                    t('users.password_confirmation')
                                }}</Label>
                                <Input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    type="password"
                                    :placeholder="
                                        t('users.password_placeholder')
                                    "
                                />
                            </div>
                        </div>

                        <div class="flex items-center space-x-3 pt-2">
                            <Checkbox
                                id="email_verified"
                                :checked="form.email_verified"
                                :key="
                                    form.email_verified
                                        ? 'verified'
                                        : 'unverified'
                                "
                                @update:checked="form.email_verified = !!$event"
                            />
                            <div class="grid gap-1.5 leading-none">
                                <label
                                    for="email_verified"
                                    class="cursor-pointer text-sm font-medium text-foreground"
                                >
                                    {{ t('users.email_verified') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ t('users.email_verified_desc') }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </form>
        </div>
    </div>
</template>
