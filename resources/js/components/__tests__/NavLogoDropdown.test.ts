import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            auth: { user: null as Record<string, unknown> | null },
            siteSettings: { top_chart_enabled: false } as Record<
                string,
                unknown
            >,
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
    DropdownMenuSeparator: {
        name: 'DropdownMenuSeparator',
        template: '<div />',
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
    // Tests mutate the module-level page object; restore its defaults so the
    // assertions are not order-dependent.
    beforeEach(() => {
        page.url = '/';
        page.props.auth.user = null;
        page.props.siteSettings = { top_chart_enabled: false };
    });

    it('shows Dashboard, Home, and station navigation for a logged-in visitor on a regular page', () => {
        page.url = '/discover';
        page.props.auth.user = loggedInUser();

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toContain('Dashboard');
        expect(links).toContain('Visit Home');
        expect(links).toContain('Discover');
        expect(links).toContain('Stations');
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

    it('renders Discover and Stations links for every visitor', () => {
        page.url = '/discover';
        page.props.auth.user = null;

        const wrapper = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        const links = linkLabels(wrapper);

        expect(links).toContain('Discover');
        expect(links).toContain('Stations');
    });

    it('renders the Top Chart link only when the site setting enables it', () => {
        page.url = '/discover';
        page.props.auth.user = null;
        page.props.siteSettings = { top_chart_enabled: true };

        const enabled = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(linkLabels(enabled)).toContain('Top Chart');

        page.props.siteSettings = { top_chart_enabled: false };

        const disabled = mount(NavLogoDropdown, {
            global: { plugins: [i18n] },
        });

        expect(linkLabels(disabled)).not.toContain('Top Chart');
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
