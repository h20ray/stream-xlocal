import { beforeEach, describe, expect, it, vi } from 'vitest';

// useCrossTabSync is a module singleton: it creates its channel once at import
// and dispose() closes it permanently. Each test therefore resets the module
// registry and re-imports so every test gets a fresh, un-disposed singleton.
//
// The BroadcastChannel stub is installed in __tests__/setup.ts and collects
// created channels on its `instances` list for inspection.
interface ChannelStub {
    onmessage: ((event: MessageEvent) => void) | null;
    closed: boolean;
    close: () => void;
}

function channel(): ChannelStub | undefined {
    const instances = (
        globalThis.BroadcastChannel as unknown as {
            instances: ChannelStub[];
        }
    ).instances;

    return instances[instances.length - 1];
}

describe('useCrossTabSync dispose', () => {
    beforeEach(() => {
        vi.resetModules();
        (
            globalThis.BroadcastChannel as unknown as {
                instances: ChannelStub[];
            }
        ).instances = [];
    });

    it('releases the channel and its handler on dispose', async () => {
        const { useCrossTabSync } = await import('./useCrossTabSync');
        const crossTab = useCrossTabSync();
        const onStop = vi.fn();
        crossTab.registerHandler(onStop);

        const ch = channel();
        expect(ch).toBeDefined();
        expect(ch?.onmessage).not.toBeNull();

        crossTab.dispose();

        expect(ch?.closed).toBe(true);
        expect(ch?.onmessage).toBeNull();
    });

    it('is safe to call dispose() on a composable that never registered', async () => {
        const { useCrossTabSync } = await import('./useCrossTabSync');
        const crossTab = useCrossTabSync();
        expect(() => crossTab.dispose()).not.toThrow();
    });

    it('stops forwarding messages after dispose', async () => {
        const { useCrossTabSync } = await import('./useCrossTabSync');
        const crossTab = useCrossTabSync();
        const onStop = vi.fn();
        crossTab.registerHandler(onStop);

        const ch = channel();
        ch?.onmessage?.({ data: { action: 'stop_playback' } } as MessageEvent);
        expect(onStop).toHaveBeenCalledTimes(1);

        crossTab.dispose();

        ch?.onmessage?.({ data: { action: 'stop_playback' } } as MessageEvent);
        expect(onStop).toHaveBeenCalledTimes(1);
    });
});
