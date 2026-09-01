import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

const { state, duck, unDuck, page } = vi.hoisted(() => {
    const state: {
        station: { id: number; name: string } | null;
        isPlaying: boolean;
    } = {
        station: null,
        isPlaying: false,
    };

    const page: {
        props: {
            auth: {
                user: { role: string } | null;
                can: { radio: { manage: boolean } } | null;
            };
        };
    } = {
        props: {
            auth: {
                user: null,
                can: { radio: { manage: false } },
            },
        },
    };

    return {
        state,
        duck: vi.fn(),
        unDuck: vi.fn(),
        page,
    };
});

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    router: { reload: vi.fn() },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string) => key,
    }),
}));

vi.mock('vue-sonner', () => ({
    toast: {
        success: vi.fn(),
        error: vi.fn(),
    },
}));

vi.mock('@/composables/useXLocalPlayer', () => ({
    useXLocalPlayer: () => ({ state, duck, unDuck }),
}));

vi.mock('@/routes/admin/radio/analytics', () => ({
    recategorize: {
        url: () => '/admin/radio/analytics/recategorize',
    },
}));

vi.mock('./TrackPreviewDialogAdminActions.vue', () => ({
    default: {
        props: ['track', 'isReclassifying'],
        emits: ['reclassify'],
        template:
            '<div class="admin-actions-stub">' +
            'front.chart.admin_actions front.chart.mark_as_ad front.chart.exclude_track' +
            '</div>',
    },
}));

vi.mock('@/components/ui/dialog', () => ({
    Dialog: {
        template: '<div><slot /></div>',
        inheritAttrs: false,
    },
    DialogContent: {
        template: '<div><slot /></div>',
        inheritAttrs: false,
    },
    DialogHeader: {
        template: '<div><slot /></div>',
    },
    DialogTitle: {
        template: '<div><slot /></div>',
    },
    DialogDescription: {
        template: '<div><slot /></div>',
    },
}));

import TrackPreviewDialog from './TrackPreviewDialog.vue';
import type { ChartTrack } from './types';

const mountWith = (props: { open: boolean; track: ChartTrack | null }) =>
    mount(TrackPreviewDialog, {
        props: props as never,
        global: {
            mocks: {
                $t: (key: string) => key,
            },
        },
    });

// happy-dom has no HTMLMediaElement.play; provide a controllable stub.
function makeAudioStub() {
    const play = vi.fn(() => Promise.resolve());
    const pause = vi.fn();

    Object.defineProperty(window.HTMLMediaElement.prototype, 'play', {
        configurable: true,
        value: play,
    });
    Object.defineProperty(window.HTMLMediaElement.prototype, 'pause', {
        configurable: true,
        value: pause,
    });
    Object.defineProperty(window.HTMLMediaElement.prototype, 'currentTime', {
        configurable: true,
        get: () => 0,
        set: () => undefined,
    });
    Object.defineProperty(window.HTMLMediaElement.prototype, 'duration', {
        configurable: true,
        get: () => 30,
        set: () => undefined,
    });

    return { play, pause };
}

const track = {
    rank: 1,
    title: 'Test Song',
    artist: 'Test Artist',
    genre: 'Pop',
    artwork_url: 'https://example.test/art.jpg',
    play_count: 100,
    movement: 'new',
    movement_delta: 0,
    preview_url: 'https://example.test/preview.mp3',
    deep_links: { spotify: 's', apple_music: 'a', youtube_music: 'y' },
} as const;

describe('TrackPreviewDialog auto-play', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        state.station = null;
        state.isPlaying = false;
        // Reset shared auth state so no test leaks its role/gate into the next.
        page.props.auth.user = null;
        page.props.auth.can = { radio: { manage: false } };
    });

    it('auto-plays the preview on open when no radio is playing', async () => {
        const { play } = makeAudioStub();

        mountWith({
            open: true,
            track,
        });

        await nextTick();
        await nextTick();

        expect(play).toHaveBeenCalled();
        expect(duck).toHaveBeenCalled();
    });

    it('does NOT auto-play when a radio stream is playing', async () => {
        const { play } = makeAudioStub();
        state.station = { id: 1, name: 'Test FM' };
        state.isPlaying = true;

        mountWith({
            open: true,
            track,
        });

        await nextTick();
        await nextTick();

        expect(play).not.toHaveBeenCalled();
        expect(duck).not.toHaveBeenCalled();
    });

    it('manual toggle still plays while a radio stream is active', async () => {
        const { play } = makeAudioStub();
        state.station = { id: 1, name: 'Test FM' };
        state.isPlaying = true;

        const wrapper = mountWith({
            open: true,
            track,
        });

        await nextTick();
        await nextTick();

        expect(play).not.toHaveBeenCalled();

        await wrapper.find('button').trigger('click');
        await nextTick();

        expect(play).toHaveBeenCalledTimes(1);
        expect(duck).toHaveBeenCalled();
    });

    it('does not auto-play when the track has no preview', async () => {
        const { play } = makeAudioStub();

        mountWith({
            open: true,
            track: { ...track, preview_url: null },
        });

        await nextTick();
        await nextTick();

        expect(play).not.toHaveBeenCalled();
    });

    it('hides admin quick actions for regular users', () => {
        page.props.auth.can = { radio: { manage: false } };

        const wrapper = mountWith({
            open: true,
            track,
        });

        expect(wrapper.text()).not.toContain('front.chart.admin_actions');
    });

    it('shows admin quick actions when the server grants radio manage', () => {
        page.props.auth.can = { radio: { manage: true } };

        const wrapper = mountWith({
            open: true,
            track,
        });

        expect(wrapper.text()).toContain('front.chart.admin_actions');
        expect(wrapper.text()).toContain('front.chart.mark_as_ad');
        expect(wrapper.text()).toContain('front.chart.exclude_track');
    });
});
