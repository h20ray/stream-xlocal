import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';
import { i18n } from '@/lib/i18n';
import type { StationProfile } from '../../types';

const { page } = vi.hoisted(() => ({
    page: { url: '/', props: { appEnv: 'local' } },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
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

vi.mock('@/components/ui/select', () => ({
    Select: {
        name: 'Select',
        props: { modelValue: { type: String, default: '' } },
        emits: ['update:modelValue'],
        template:
            '<select :value="modelValue" data-test="debug-select" @change="$emit(\'update:modelValue\', $event.target.value)"><slot /></select>',
    },
    SelectTrigger: { name: 'SelectTrigger', template: '<div><slot /></div>' },
    SelectValue: { name: 'SelectValue', template: '<span><slot /></span>' },
    SelectContent: { name: 'SelectContent', template: '<div><slot /></div>' },
    SelectItem: {
        name: 'SelectItem',
        props: ['value'],
        template: '<option :value="value"><slot /></option>',
    },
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
    // Tests mutate the module-level page object (appEnv); restore the default
    // so debug-visible assertions do not leak into earlier/later tests.
    beforeEach(() => {
        page.props.appEnv = 'production';
    });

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

    it('renders the debug effect switcher only in debug environments', () => {
        page.props.appEnv = 'local';

        const wrapper = mountHero(station());

        expect(wrapper.find('[data-test="debug-select"]').exists()).toBe(true);
        expect(wrapper.find('[data-test="debug-select"]').text()).toContain(
            'None',
        );

        page.props.appEnv = 'production';

        const productionWrapper = mountHero(station());

        expect(
            productionWrapper.find('[data-test="debug-select"]').exists(),
        ).toBe(false);
    });

    it('previews a selected effect without marking a non-premium station as premium', async () => {
        page.props.appEnv = 'local';
        const stationProfile = station();
        const wrapper = mountHero(stationProfile);

        await wrapper.find('[data-test="debug-select"]').setValue('aurora');

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(true);
        // Preview is in-memory only — it never mutates the station prop.
        expect(stationProfile.settings_json?.title_effect).toBeUndefined();
        expect(stationProfile.is_premium).toBe(false);
    });

    it('clears the previewed effect when None is selected', async () => {
        page.props.appEnv = 'local';
        const wrapper = mountHero(station());

        await wrapper.find('[data-test="debug-select"]').setValue('aurora');
        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(true);

        await wrapper.find('[data-test="debug-select"]').setValue('none');

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
    });

    it('clears the previewed effect when navigating to another station', async () => {
        page.props.appEnv = 'local';
        const wrapper = mountHero(station({ id: 1 }));

        await wrapper.find('[data-test="debug-select"]').setValue('aurora');
        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(true);

        await wrapper.setProps({ station: station({ id: 2 }) });

        expect(wrapper.find('[data-test="text-effect"]').exists()).toBe(false);
    });
});
