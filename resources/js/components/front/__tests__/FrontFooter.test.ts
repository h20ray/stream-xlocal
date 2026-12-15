import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { siteSettings: {} } }),
    Link: { name: 'Link', template: '<a><slot /></a>' },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, params?: Record<string, unknown>) =>
            params?.station ? `${key}:${params.station}` : key,
    }),
}));

vi.mock('@/composables/front/useFireflyField', () => ({
    useFireflyField: vi.fn(),
}));

import FrontFooter from '../FrontFooter.vue';

describe('FrontFooter', () => {
    it('renders directory links and the bottom bar by default', () => {
        const wrapper = mount(FrontFooter);

        expect(wrapper.text()).toContain('front.footer.cities_title');
        expect(wrapper.text()).toContain('front.footer.genres_title');
        expect(wrapper.find('[data-test="footer-bottom-bar"]').exists()).toBe(
            true,
        );
    });

    it('renders the decorative scene in the always-dark directory footer', () => {
        const wrapper = mount(FrontFooter);
        const scene = wrapper.find('.footer-scene');

        expect(wrapper.find('footer').classes()).toContain('dark');
        expect(wrapper.find('footer').classes()).toContain('shrink-0');
        expect(scene.exists()).toBe(true);
        expect(scene.attributes('aria-hidden')).toBe('true');
        expect(scene.find('img').attributes('loading')).toBe('lazy');
        expect(scene.find('img').attributes('alt')).toBe('');

        const bottomBar = wrapper.find('[data-test="footer-bottom-bar"]');
        expect(
            bottomBar.element.compareDocumentPosition(scene.element) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });

    it('renders only the station copyright for a premium station', () => {
        const wrapper = mount(FrontFooter, {
            props: { stationName: 'Test FM' },
        });

        expect(wrapper.text()).toContain('front.footer.privacy');
        expect(wrapper.text()).toContain('front.footer.terms');
        expect(wrapper.text()).not.toContain('front.footer.explore_title');
        expect(wrapper.text()).not.toContain('front.footer.cities_title');
        expect(wrapper.text()).toContain(
            'front.footer.station_copyright:Test FM',
        );
        expect(wrapper.text()).not.toContain('front.footer.tagline');
        expect(wrapper.text()).not.toContain('front.footer.copyright');
        expect(wrapper.find('.footer-scene').exists()).toBe(false);
        expect(wrapper.find('footer').classes()).toContain('shrink-0');
    });
});
