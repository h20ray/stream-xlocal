<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as storeMember } from '@/routes/partner/news/team';

const props = defineProps<{
    stationId: number;
    roles: { value: string; label: string }[];
    assignableRoles: string[];
    registerUrl: string;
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
        class="space-y-4 rounded-md border border-white/15 bg-gray-900 p-5"
        @submit.prevent="submit"
    >
        <h3 class="text-lg font-semibold text-white">
            {{ $t('news_admin.team.invite_title') }}
        </h3>
        <p class="text-base text-white/70">
            {{ $t('news_admin.team.invite_hint') }}
            <a
                :href="registerUrl"
                target="_blank"
                rel="noopener"
                class="break-all text-blue-300 underline"
                >{{ registerUrl }}</a
            >
        </p>
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem]">
            <div class="space-y-1">
                <label
                    for="news-invite-email"
                    class="block font-semibold text-white"
                    >{{ $t('news_admin.team.email') }}</label
                >
                <input
                    id="news-invite-email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="off"
                    class="h-11 w-full rounded border border-white/20 bg-white px-3 text-base text-gray-900"
                    :placeholder="$t('news_admin.team.email_placeholder')"
                />
            </div>
            <div class="space-y-1">
                <label
                    for="news-invite-role"
                    class="block font-semibold text-white"
                    >{{ $t('news_admin.team.role') }}</label
                >
                <select
                    id="news-invite-role"
                    v-model="form.role"
                    class="h-11 w-full rounded border border-white/20 bg-white px-2 text-base text-gray-900"
                >
                    <option
                        v-for="role in roles.filter((item) =>
                            assignableRoles.includes(item.value),
                        )"
                        :key="role.value"
                        :value="role.value"
                    >
                        {{ role.label }}
                    </option>
                </select>
            </div>
        </div>
        <p class="text-sm text-white/70">
            {{ $t(`news_admin.team.role_desc.${form.role}`) }}
        </p>
        <p
            v-if="form.errors.email || form.errors.role"
            class="rounded border border-red-400/40 bg-red-500/10 p-3 text-base text-red-200"
            role="alert"
        >
            {{ form.errors.email || form.errors.role }}
        </p>
        <button
            type="submit"
            class="min-h-11 rounded-md bg-blue-600 px-5 text-base font-semibold text-white hover:bg-blue-500 disabled:opacity-50"
            :disabled="form.processing"
        >
            {{ $t('news_admin.team.invite') }}
        </button>
    </form>
</template>
