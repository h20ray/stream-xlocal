import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, ref } from 'vue';
import { useAnimationVisibility } from '../useAnimationVisibility';

describe('useAnimationVisibility', () => {
    let disconnectSpy: ReturnType<typeof vi.fn>;
    let observeSpy: ReturnType<typeof vi.fn>;
    let addListenerSpy: ReturnType<typeof vi.spyOn>;
    let removeListenerSpy: ReturnType<typeof vi.spyOn>;
    let originalIntersectionObserver: typeof IntersectionObserver;

    beforeEach(() => {
        disconnectSpy = vi.fn();
        observeSpy = vi.fn();
        originalIntersectionObserver = globalThis.IntersectionObserver;

        globalThis.IntersectionObserver = class MockIntersectionObserver {
            observe = observeSpy;
            disconnect = disconnectSpy;
            unobserve = vi.fn();
        } as unknown as typeof IntersectionObserver;

        addListenerSpy = vi.spyOn(document, 'addEventListener');
        removeListenerSpy = vi.spyOn(document, 'removeEventListener');
    });

    afterEach(() => {
        globalThis.IntersectionObserver = originalIntersectionObserver;
        vi.restoreAllMocks();
    });

    function createHarness() {
        return defineComponent({
            setup() {
                const elRef = ref<HTMLElement | null>(null);
                const { isVisible } = useAnimationVisibility(elRef);

                return { elRef, isVisible };
            },
            template: '<div ref="elRef">{{ isVisible }}</div>',
        });
    }

    it('observes on mount, disconnects on unmount, and ref-counts visibilitychange listener without leaking', () => {
        const Harness = createHarness();
        const w1 = mount(Harness);
        const w2 = mount(Harness);

        const addedVisibilityCalls = addListenerSpy.mock.calls.filter(
            ([event]: unknown[]) => event === 'visibilitychange',
        );
        expect(addedVisibilityCalls).toHaveLength(1);
        expect(observeSpy).toHaveBeenCalledTimes(2);

        w1.unmount();
        expect(disconnectSpy).toHaveBeenCalledTimes(1);
        const removedAfterFirst = removeListenerSpy.mock.calls.filter(
            ([event]: unknown[]) => event === 'visibilitychange',
        );
        expect(removedAfterFirst).toHaveLength(0);

        w2.unmount();
        expect(disconnectSpy).toHaveBeenCalledTimes(2);
        const removedAfterSecond = removeListenerSpy.mock.calls.filter(
            ([event]: unknown[]) => event === 'visibilitychange',
        );
        expect(removedAfterSecond).toHaveLength(1);
    });
});
