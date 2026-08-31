import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            auth: {
                user: null as Record<string, unknown> | null,
                profile: null as Record<string, unknown> | null,
            },
            siteSettings: { reward_plugin_enabled: false },
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    usePage: () => page,
}));

vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', template: '<button><slot /></button>' },
}));

vi.mock('@/components/ui/sidebar', () => ({
    SidebarTrigger: {
        name: 'SidebarTrigger',
        template: '<button data-test="sidebar-trigger" />',
    },
}));

vi.mock('@/composables/useAppearance', () => ({
    useAppearance: () => ({
        appearance: { value: 'light' },
        updateAppearance: vi.fn(),
    }),
}));

vi.mock('@/components/NavLogoDropdown.vue', () => ({
    default: { name: 'NavLogoDropdown', template: '<div />' },
}));

import { i18n } from '@/lib/i18n';
import FrontHeader from '../FrontHeader.vue';

describe('FrontHeader', () => {
    it('renders the sidebar toggle by default', () => {
        page.props.auth.user = null;
        page.props.auth.profile = null;

        const wrapper = mount(FrontHeader, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="sidebar-trigger"]').exists()).toBe(
            true,
        );
    });

    it('hides the sidebar toggle when requested', () => {
        page.props.auth.user = null;
        page.props.auth.profile = null;

        const wrapper = mount(FrontHeader, {
            props: { hideSidebarToggle: true },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="sidebar-trigger"]').exists()).toBe(
            false,
        );
    });

    it('renders user initials in avatar fallback when avatar_url is missing', () => {
        page.props.auth.user = { id: 1, name: 'Andoru Ray' };
        page.props.auth.profile = {
            username: 'andoru',
            avatar_url: null,
            level: 3,
            xp: 0,
            points: 0,
            coins: 20,
            current_streak_days: 0,
            profile_url: '/profile/andoru',
        };

        const wrapper = mount(FrontHeader, {
            global: { plugins: [i18n] },
        });

        expect(wrapper.text()).toContain('AR');
        expect(wrapper.text()).toContain('Lv 3');
    });

    it('shows the coin capsule on a ptcg page even without a profile row', () => {
        page.url = '/ptcg/packs';
        page.props.auth.user = { id: 1, name: 'Coin Collector', coins: 42 };
        page.props.auth.profile = null;

        const wrapper = mount(FrontHeader, {
            global: { plugins: [i18n] },
        });

        // Coin segment links to the pack shop route and shows the balance.
        const coinLink = wrapper.find('a[href="/ptcg/packs"]');
        expect(coinLink.exists()).toBe(true);
        expect(wrapper.text()).toContain('42');
    });
});
