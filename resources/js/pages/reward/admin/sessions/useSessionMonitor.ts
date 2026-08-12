import { router, usePoll } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { index as sessionsIndex } from '@/routes/admin/reward/sessions';
import type { SelectedUser, SessionsPageProps, UserItem } from './types';

export function useSessionMonitor(props: {
    filters?: SessionsPageProps['filters'];
    selectedUser?: SelectedUser | null;
}) {
    const { t } = useI18n();

    const search = ref(props.filters?.search ?? '');
    const statusFilter = ref(props.filters?.status ?? 'all');
    const isModalOpen = ref(!!props.selectedUser);
    const loadingUserId = ref<number | null>(null);

    let requestSequence = 0;

    usePoll(15000, {
        only: ['users', 'stats'],
    });

    watch(
        () => props.selectedUser,
        (user) => {
            isModalOpen.value = !!user;
            loadingUserId.value = null;
        },
    );

    function filterQuery() {
        return {
            search: search.value.trim() || undefined,
            status:
                statusFilter.value === 'all' ? undefined : statusFilter.value,
        };
    }

    function applyFilters() {
        router.get(sessionsIndex.url(), filterQuery(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    function openUserSessionsModal(user: UserItem) {
        const sequence = ++requestSequence;

        loadingUserId.value = user.id;

        router.get(
            sessionsIndex.url(),
            {
                ...filterQuery(),
                user_id: user.id,
            },
            {
                preserveState: true,
                preserveScroll: true,
                only: ['selectedUser', 'selectedUserSessions', 'filters'],
                onFinish: () => {
                    if (sequence === requestSequence) {
                        loadingUserId.value = null;
                    }
                },
                onError: () => {
                    if (sequence === requestSequence) {
                        loadingUserId.value = null;
                        toast.error(t('rewards.admin.load_sessions_error'));
                    }
                },
            },
        );
    }

    function closeModal() {
        requestSequence += 1;
        isModalOpen.value = false;

        router.get(
            sessionsIndex.url(),
            filterQuery(),
            {
                preserveState: true,
                preserveScroll: true,
                only: ['selectedUser', 'selectedUserSessions', 'filters'],
            },
        );
    }

    return {
        search,
        statusFilter,
        isModalOpen,
        loadingUserId,
        applyFilters,
        openUserSessionsModal,
        closeModal,
    };
}
