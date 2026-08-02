import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

// The dialog uses the player for ducking and the radio state. Mock it so tests
// can drive `state.station` / `state.isPlaying` and assert ducking.
const { state, duck, unDuck } = vi.hoisted(() => {
    const state: {
        station: { id: number; name: string } | null;
        isPlaying: boolean;
    } = {
        station: null,
        isPlaying: false,
    };

    return {
        state,
        duck: vi.fn(),
        unDuck: vi.fn(),
    };
});

vi.mock('@/composables/useXlocalPlayer', () => ({
    useXlocalPlayer: () => ({ state, duck, unDuck }),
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
});
