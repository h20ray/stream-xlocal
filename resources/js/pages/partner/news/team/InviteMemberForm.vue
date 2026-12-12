<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store as storeMember } from '@/routes/partner/news/team';

const props = defineProps<{
    stationId: number;
    roles: { value: string; label: string }[];
    assignableRoles: string[];
}>();

const form = useForm({
    email: '',
    role: 'contributor',
});

function submit(): void {
    form.post(storeMember.url(props.stationId), {
        preserveScroll: true,
        onSuccess: () => form.reset('email'),
    });
}
</script>

<template>
    <form
        class="space-y-4 rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
        @submit.prevent="submit"
    >
        <h3 class="text-lg font-semibold">
            {{ $t('news_admin.team.invite_title') }}
        </h3>
        <p class="text-base text-muted-foreground">
            {{ $t('news_admin.team.invite_hint') }}
        </p>
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem]">
            <div class="space-y-2">
                <Label for="news-invite-email" class="text-base">{{
                    $t('news_admin.team.email')
                }}</Label>
                <Input
                    id="news-invite-email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="off"
                    class="h-11 md:text-base"
                    :placeholder="$t('news_admin.team.email_placeholder')"
                />
            </div>
            <div class="space-y-2">
                <Label for="news-invite-role" class="text-base">{{
                    $t('news_admin.team.role')
                }}</Label>
                <Select v-model="form.role">
                    <SelectTrigger
                        id="news-invite-role"
                        class="h-11 w-full md:text-base"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="role in roles.filter((item) =>
                                assignableRoles.includes(item.value),
                            )"
                            :key="role.value"
                            :value="role.value"
                            class="text-base"
                        >
                            {{ role.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>
        <p class="text-sm text-muted-foreground">
            {{ $t(`news_admin.team.role_desc.${form.role}`) }}
        </p>
        <p
            v-if="form.errors.email || form.errors.role"
            class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-base text-destructive"
            role="alert"
        >
            {{ form.errors.email || form.errors.role }}
        </p>
        <Button type="submit" size="xl" :disabled="form.processing">
            {{ $t('news_admin.team.invite') }}
        </Button>
    </form>
</template>
