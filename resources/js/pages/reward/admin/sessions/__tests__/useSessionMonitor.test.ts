import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick, reactive } from 'vue';

const usePollMock = vi.hoisted(() =>
    vi.fn(() => ({ start: vi.fn(), stop: vi.fn() })),
);

vi.mock('@inertiajs/vue3', () => ({
    router: { get: vi.fn() },
    usePoll: usePollMock,
}));

vi.mock('@/routes/admin/reward/sessions', () => ({
    index: Object.assign(
        () => ({ url: '/admin/reward/sessions', method: 'get' }),
        { url: () => '/admin/reward/sessions' },
    ),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));

vi.mock('vue-sonner', () => ({
    toast: { error: vi.fn() },
}));

import { toast } from 'vue-sonner';
import type { SelectedUser, UserItem } from '../types';
import { useSessionMonitor } from '../useSessionMonitor';

const user: UserItem = {
    id: 7,
    name: 'Ada Lovelace',
    email: 'ada@example.test',
    total_sessions: 3,
    active_sessions_count: 1,
    total_eligible_seconds: 600,
    total_rewarded_seconds: 300,
    last_heartbeat_at: null,
};

const selectedUser: SelectedUser = {
    id: 7,
    name: 'Ada Lovelace',
    email: 'ada@example.test',
    total_sessions: 3,
    sessions_returned: 3,
    sessions_limit: 50,
    sessions_has_more: false,
    sessions_truncated: false,
};

function mountMonitor(
    initial: {
        filters?: Record<string, string | number | undefined>;
        selectedUser?: SelectedUser | null;
    } = {},
) {
    const reactiveProps = reactive({
        filters: initial.filters ?? {},
        selectedUser: initial.selectedUser ?? null,
    });

    let monitor!: ReturnType<typeof useSessionMonitor>;

    mount(
        defineComponent({
            setup() {
                monitor = useSessionMonitor(reactiveProps);

                return () => null;
            },
        }),
    );

    return { monitor, props: reactiveProps };
}

type GetOptions = {
    preserveState?: boolean;
    preserveScroll?: boolean;
    replace?: boolean;
    only?: string[];
    onFinish?: () => void;
    onError?: () => void;
};

function lastGetCall(): [
    url: string,
    data?: Record<string, unknown>,
    options?: GetOptions,
] {
    const call = vi.mocked(router.get).mock.calls.at(-1);

    return call as unknown as [
        string,
        Record<string, unknown> | undefined,
        GetOptions | undefined,
    ];
}

describe('useSessionMonitor', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('polls the overview props every 15 seconds', () => {
        mountMonitor();

        expect(usePollMock).toHaveBeenCalledWith(15000, {
            only: ['users', 'stats'],
        });
    });

    it('applies the current search and status filters', () => {
        const { monitor } = mountMonitor();

        monitor.search.value = 'Needle';
        monitor.statusFilter.value = 'active';
        monitor.applyFilters();

        const [url, data, options] = lastGetCall();

        expect(url).toBe('/admin/reward/sessions');
        expect(data).toEqual({ search: 'Needle', status: 'active' });
        expect(options).toMatchObject({
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    });

    it('omits empty filter values from the query', () => {
        const { monitor } = mountMonitor();

        monitor.search.value = '   ';
        monitor.statusFilter.value = 'all';
        monitor.applyFilters();

        const [, data] = lastGetCall();

        expect(data).toEqual({});
    });

    it('opens the user sessions dialog with scoped partial props', () => {
        const { monitor } = mountMonitor();

        monitor.openUserSessionsModal(user);

        expect(monitor.loadingUserId.value).toBe(7);

        const [url, data, options] = lastGetCall();

        expect(url).toBe('/admin/reward/sessions');
        expect(data).toMatchObject({ user_id: 7 });
        expect(options?.only).toEqual([
            'selectedUser',
            'selectedUserSessions',
            'filters',
        ]);

        options?.onFinish?.();

        expect(monitor.loadingUserId.value).toBeNull();
    });

    it('ignores stale finishes so a newer request keeps its loading state', () => {
        const { monitor } = mountMonitor();

        monitor.openUserSessionsModal(user);
        const firstRequest = lastGetCall();

        monitor.openUserSessionsModal({ ...user, id: 8 });
        const secondRequest = lastGetCall();

        firstRequest[2]?.onFinish?.();

        expect(monitor.loadingUserId.value).toBe(8);

        secondRequest[2]?.onFinish?.();

        expect(monitor.loadingUserId.value).toBeNull();
    });

    it('shows a translated error toast when the detail request fails', () => {
        const { monitor } = mountMonitor();

        monitor.openUserSessionsModal(user);

        const [, , options] = lastGetCall();

        options?.onError?.();

        expect(monitor.loadingUserId.value).toBeNull();
        expect(toast.error).toHaveBeenCalledWith(
            'rewards.admin.load_sessions_error',
        );
    });

    it('closes the dialog and clears the selected user from the query', async () => {
        const { monitor, props } = mountMonitor();

        props.selectedUser = selectedUser;
        await nextTick();

        expect(monitor.isModalOpen.value).toBe(true);

        monitor.closeModal();

        expect(monitor.isModalOpen.value).toBe(false);

        const [, data, options] = lastGetCall();

        expect(data).not.toHaveProperty('user_id');
        expect(options?.only).toEqual([
            'selectedUser',
            'selectedUserSessions',
            'filters',
        ]);
    });
});
