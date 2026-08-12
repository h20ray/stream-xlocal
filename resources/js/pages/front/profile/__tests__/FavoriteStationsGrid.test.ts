import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { i18n } from '@/lib/i18n';
import FavoriteStationsGrid from '../FavoriteStationsGrid.vue';
import type { StationCard } from '../types';

vi.mock('@inertiajs/vue3', () => ({
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

function station(overrides: Partial<StationCard> = {}): StationCard {
    return {
        id: 1,
        name: 'Test FM',
        slug: 'test-fm',
        country: 'Indonesia',
        country_code: null,
        genre: 'Pop',
        logo_url: null,
        is_premium: false,
        custom_slug: null,
        route_alias: null,
        ...overrides,
    };
}

describe('FavoriteStationsGrid', () => {
    it('renders followed stations with canonical public links', () => {
        const wrapper = mount(FavoriteStationsGrid, {
            props: { stations: [station()] },
            global: { plugins: [i18n] },
        });

        expect(wrapper.text()).toContain('Test FM');
        expect(wrapper.find('a').attributes('href')).toBe(
            '/radio/indonesia/test-fm',
        );
    });

    it('uses the short alias link for premium stations', () => {
        const wrapper = mount(FavoriteStationsGrid, {
            props: {
                stations: [
                    station({
                        is_premium: true,
                        route_alias: 'testfm',
                    }),
                ],
            },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('a').attributes('href')).toBe('/testfm');
    });

    it('renders an empty state when no stations are followed', () => {
        const wrapper = mount(FavoriteStationsGrid, {
            props: { stations: [] },
            global: { plugins: [i18n] },
        });

        expect(wrapper.text()).toContain('No favorite stations yet');
    });
});
