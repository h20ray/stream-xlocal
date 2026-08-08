import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            auth: { user: null as Record<string, unknown> | null },
        },
    },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

vi.mock('@/routes', () => ({
    dashboard: () => '/dashboard',
}));

vi.mock('@/components/AppLogo.vue', () => ({
    default: { name: 'AppLogo', template: '<span />' },
}));

vi.mock('@/components/ui/dropdown-menu', () => ({
    DropdownMenu: { name: 'DropdownMenu', template: '<div><slot /></div>' },
    DropdownMenuContent: {
        name: 'DropdownMenuContent',
        template: '<div><slot /></div>',
    },
    DropdownMenuItem: {
        name: 'DropdownMenuItem',
        template: '<div><slot /></div>',
    },
    DropdownMenuTrigger: {
        name: 'DropdownMenuTrigger',
        template: '<div><slot /></div>',
    },
}));

vi.mock('@/components/ui/sidebar', () => ({
    SidebarMenuButton: {
        name: 'SidebarMenuButton',
        template: '<button><slot /></button>',
    },
}));

import { i18n } from '@/lib/i18n';
import NavLogoDropdown from '../NavLogoDropdown.vue';

function loggedInUser(): Record<string, unknown> {
    return { id: 1, name: 'Test User', role: 'admin' };
}

function linkLabels(wrapper: ReturnType<typeof mount>): string[] {
    return wrapper.findAll('a').map((link) => link.text().trim());
}

describe('NavLogoDropdown', () => {
    it('shows only Dashboard and Home items for a logged-in visitor on a regular page', () => {
        page.url = '/discover';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toContain('Dashboard');
        expect(links).toContain('Visit Home');
        expect(links).toHaveLength(2);
    });

    it('hides the Dashboard item while on the dashboard', () => {
        page.url = '/dashboard';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).not.toContain('Dashboard');
        expect(links).toContain('Visit Home');
    });

    it('hides the Home item while on the home page', () => {
        page.url = '/';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toContain('Dashboard');
        expect(links).not.toContain('Visit Home');
    });

    it('never renders Discover or Radio station links', () => {
        page.url = '/discover';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const text = wrapper.text();

        expect(text).not.toContain('Discover');
        expect(text).not.toContain('Stations');
    });

    it('hides the Dashboard item for guests', () => {
        page.url = '/radio';
        page.props.auth.user = null;

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).not.toContain('Dashboard');
        expect(links).toContain('Visit Home');
    });
});
