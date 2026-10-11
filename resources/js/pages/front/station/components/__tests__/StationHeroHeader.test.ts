import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { i18n } from '@/lib/i18n';
import type { StationProfile } from '../../types';

vi.mock('@inertiajs/vue3', () => ({
    Link: {
        name: 'Link',
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

vi.mock('@/components/AndoruTextEffect.vue', () => ({
    default: {
        name: 'AndoruTextEffect',
        template: '<span data-test="text-effect" />',
    },
}));

vi.mock('@/components/AnimatedNumber.vue', () => ({
    default: { name: 'AnimatedNumber', template: '<span />' },
}));

vi.mock('@/components/ui/button', () => ({
    Button: { name: 'Button', template: '<button><slot /></button>' },
}));

vi.mock('@/components/ui/skeleton', () => ({
    Skeleton: { name: 'Skeleton', template: '<div />' },
}));

import StationHeroHeader from '../StationHeroHeader.vue';

function station(overrides: Partial<StationProfile> = {}): StationProfile {
    return {
        id: 1,
        name: 'Test FM',
        slug: 'test-fm',
        country: 'Indonesia',
        country_code: 'id',
        genre: 'Pop',
        description: null,
        stream_url: 'https://example.test/stream.mp3',
        logo_url: null,
        cover_url: null,
        banner_url: null,
        listeners: 0,
        is_verified: false,
        is_premium: false,
        broadcast_year: null,
        social_links: [],
        primary_color: null,
        secondary_color: null,
        api_base_url: null,
        station_identifier: null,
        provider: null,
        metadata: null,
        supports_requests: false,
        settings_json: {},
        ...overrides,
    };
}

function mountHero(stationProfile: StationProfile) {
    return mount(StationHeroHeader, {
        props: {
            station: stationProfile,
            isFollowed: false,
            isCurrentPlaying: false,
            isCurrentLoading: false,
            activeListeners: 0,
            editUrl: null,
        },
        global: { plugins: [i18n] },
    });
}

describe('StationHeroHeader premium title effect', () => {
    it('does not render a text effect when no title_effect is set', () => {
        const wrapper = mountHero(station({ settings_json: {} }));

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Test FM');
    });

    it('renders the text effect for a premium station with a title_effect', () => {
        const wrapper = mountHero(
            station({
                is_premium: true,
                settings_json: { title_effect: 'aurora' },
            }),
        );

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(true);
    });

    it('does not render a text effect for a non-premium station even when title_effect is set', () => {
        const wrapper = mountHero(
            station({
                is_premium: false,
                settings_json: { title_effect: 'aurora' },
            }),
        );

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Test FM');
    });

    it('does not render a text effect for a premium station with effect none', () => {
        const wrapper = mountHero(
            station({
                is_premium: true,
                settings_json: { title_effect: 'none' },
            }),
        );

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
    });

    it('does not render a text effect for a premium station without a title_effect', () => {
        const wrapper = mountHero(station({ is_premium: true }));

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
    });
});
