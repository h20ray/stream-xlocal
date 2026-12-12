<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { UserCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { destroy as stopImpersonation } from '@/routes/impersonation';

const { t } = useI18n();
const page = usePage();

const impersonator = computed(() => page.props.auth?.impersonator ?? null);
const userName = computed(() => page.props.auth?.user?.name ?? '');

const leave = () => {
    router.delete(stopImpersonation.url());
};
</script>

<template>
    <div
        v-if="impersonator"
        class="fixed inset-x-0 bottom-0 z-[100] flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-500 px-4 py-2 text-sm font-medium text-amber-950 shadow-lg"
        role="status"
    >
        <UserCheck class="size-4 shrink-0" />
        <span>
            {{
                t('common.impersonation.banner', {
                    user: userName,
                    admin: impersonator,
                })
            }}
        </span>
        <button
            type="button"
            class="rounded-md bg-amber-950 px-3 py-1 text-xs font-semibold text-amber-50 hover:bg-amber-900 focus-visible:ring-2 focus-visible:ring-amber-950 focus-visible:ring-offset-2 focus-visible:outline-none"
            @click="leave"
        >
            {{ t('common.impersonation.leave') }}
        </button>
    </div>
</template>
