/**
 * Vitest setup — runs before test modules are imported.
 *
 * The player composables read `Audio` and `BroadcastChannel` from the module
 * scope, so the globals must be stubbed before those modules load. happy-dom
 * provides `Audio` but not `BroadcastChannel`, so both are installed here.
 */
class AudioStub {
    src = '';
    volume = 1;
    paused = true;
    currentTime = 0;
    play = vi.fn(() => Promise.resolve());
    pause = vi.fn();
    load = vi.fn();
    addEventListener = vi.fn();
    removeEventListener = vi.fn();
}

class BroadcastChannelStub {
    static instances: BroadcastChannelStub[] = [];
    onmessage: ((event: MessageEvent) => void) | null = null;
    closed = false;
    postMessage = vi.fn();

    constructor(public name: string) {
        BroadcastChannelStub.instances.push(this);
    }

    close(): void {
        this.closed = true;
    }
}

// @ts-expect-error happy-dom's Audio is a stub; the tests never use real audio.
globalThis.Audio = AudioStub;
globalThis.BroadcastChannel =
    BroadcastChannelStub as unknown as typeof BroadcastChannel;

// Note: the stub's `instances` array is intentionally NOT cleared here. The
// player composables create their channel/audio at module import time, and
// Vitest isolates each test file in a fresh module registry, so the channel
// created on import stays reachable for the whole file.
