import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { useFireflyField } from '../useFireflyField';

const Host = defineComponent({
    setup() {
        const canvasRef = ref<HTMLCanvasElement | null>(null);
        useFireflyField(canvasRef, '/images/footer/firefly.webp');

        return () => h('canvas', { ref: canvasRef });
    },
});

describe('useFireflyField', () => {
    afterEach(() => {
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
    });

    it('mounts and unmounts safely when canvas 2D is unavailable', () => {
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(
            null,
        );

        const wrapper = mount(Host);

        expect(() => wrapper.unmount()).not.toThrow();
    });

    it('disconnects its resize observer on unmount', () => {
        const disconnect = vi.fn();
        vi.stubGlobal(
            'ResizeObserver',
            class {
                observe = vi.fn();
                disconnect = disconnect;
            },
        );
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(
            {} as CanvasRenderingContext2D,
        );

        const wrapper = mount(Host);
        wrapper.unmount();

        expect(disconnect).toHaveBeenCalledOnce();
    });

    it('follows reduced-motion changes and removes its listener on unmount', () => {
        const query = {
            matches: false,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        };
        vi.stubGlobal(
            'matchMedia',
            vi.fn(() => query),
        );
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(
            {} as CanvasRenderingContext2D,
        );

        const wrapper = mount(Host);

        expect(query.addEventListener).toHaveBeenCalledWith(
            'change',
            expect.any(Function),
        );
        const handler = query.addEventListener.mock.calls[0][1];

        wrapper.unmount();

        expect(query.removeEventListener).toHaveBeenCalledWith(
            'change',
            handler,
        );
    });
});
