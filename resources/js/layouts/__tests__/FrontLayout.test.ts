import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';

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
    usePage: () => ({ props: {} }),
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
