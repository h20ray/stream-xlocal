import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import FrontFooter from '@/components/front/FrontFooter.vue';
import FrontHeader from '@/components/FrontHeader.vue';
import FrontSidebar from '@/components/FrontSidebar.vue';

// The FrontLayout mounts the real useXLocalPlayer, which transitively pulls in
// Echo/Pusher and wayfinder routes. Mock the player module so this test focuses
// purely on the layout glue: it must tear the player down on unmount.
const { dispose } = vi.hoisted(() => ({ dispose: vi.fn() }));

vi.mock('@/composables/useXLocalPlayer', () => {
    const state = reactive({
        isPlaying: false,
        isLoading: false,
        station: null,
        error: null,
        volume: 1,
        isMuted: false,
        isExpanded: false,
        metadata: {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
        },
    });
    const dispose = vi.fn();

    return {
        state,
        useXLocalPlayer: () => ({ state, dispose }),
    };
});

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
}));

const { page } = vi.hoisted(() => ({
    page: {
        url: '/',
        props: {
            station: null as { is_premium?: boolean; name?: string } | null,
            stationPwa: null,
            pwa: null,
        },
    },
}));

const { pwaInstall } = vi.hoisted(() => ({
    pwaInstall: { standalone: { value: false } },
}));

vi.mock('@/composables/usePwaInstall', () => ({
    usePwaInstall: () => ({
        isInstallable: { value: false },
        isIos: { value: false },
        isStandalone: pwaInstall.standalone,
        showIosPrompt: { value: false },
        closeIosPrompt: () => undefined,
        install: vi.fn(),
        syncPwaHead: vi.fn(),
    }),
    syncPwaHead: vi.fn(),
}));

import FrontLayout from '../FrontLayout.vue';

describe('FrontLayout player lifecycle', () => {
    beforeEach(() => {
        dispose.mockClear();
    });

    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('does not dispose the player on mount', () => {
        mount(FrontLayout, { shallow: true });

        expect(dispose).not.toHaveBeenCalled();
    });

    it('does not dispose the player when the layout unmounts', () => {
        const wrapper = mount(FrontLayout, { shallow: true });

        wrapper.unmount();

        expect(dispose).not.toHaveBeenCalled();
    });
});

describe('FrontLayout premium PWA chrome', () => {
    function mountFrontLayout() {
        return mount(FrontLayout, {
            shallow: true,
            global: {
                stubs: {
                    AppShell: { template: '<div><slot /></div>' },
                    AppContent: { template: '<div><slot /></div>' },
                },
            },
        });
    }

    it('hides the sidebar and toggle for a premium station in standalone mode', () => {
        page.props.station = { is_premium: true };
        pwaInstall.standalone.value = true;

        const wrapper = mountFrontLayout();

        expect(wrapper.findComponent(FrontSidebar).exists()).toBe(false);
        expect(
            wrapper.findComponent(FrontHeader).props('hideSidebarToggle'),
        ).toBe(true);
    });

    it('keeps the sidebar for a premium station outside standalone mode', () => {
        page.props.station = { is_premium: true };
        pwaInstall.standalone.value = false;

        const wrapper = mountFrontLayout();

        expect(wrapper.findComponent(FrontSidebar).exists()).toBe(true);
        expect(
            wrapper.findComponent(FrontHeader).props('hideSidebarToggle'),
        ).toBe(false);
    });

    it('keeps the sidebar for a regular station in standalone mode', () => {
        page.props.station = { is_premium: false };
        pwaInstall.standalone.value = true;

        const wrapper = mountFrontLayout();

        expect(wrapper.findComponent(FrontSidebar).exists()).toBe(true);
        expect(
            wrapper.findComponent(FrontHeader).props('hideSidebarToggle'),
        ).toBe(false);
    });
});

describe('FrontLayout footer', () => {
    function mountFrontLayout() {
        return mount(FrontLayout, {
            shallow: true,
            global: {
                stubs: {
                    AppShell: { template: '<div><slot /></div>' },
                    AppContent: { template: '<div><slot /></div>' },
                },
            },
        });
    }

    beforeEach(() => {
        pwaInstall.standalone.value = false;
    });

    it('renders the station footer on a premium station page', () => {
        page.props.station = { is_premium: true, name: 'Test FM' };

        const footer = mountFrontLayout().findComponent(FrontFooter);

        expect(footer.exists()).toBe(true);
        expect(footer.props('stationName')).toBe('Test FM');
    });

    it('renders the full footer on a regular station page', () => {
        page.props.station = { is_premium: false, name: 'Test FM' };

        const footer = mountFrontLayout().findComponent(FrontFooter);

        expect(footer.props('stationName')).toBeNull();
    });

    it('renders the full footer on non-station pages', () => {
        page.props.station = null;

        const footer = mountFrontLayout().findComponent(FrontFooter);

        expect(footer.props('stationName')).toBeNull();
    });
});
