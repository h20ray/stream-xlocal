const CHANNEL_NAME = 'radio_player_channel';

let playerChannel: BroadcastChannel | null = null;
let channelHandlerRegistered = false;
let stopPlaybackCallback: (() => void) | null = null;

if (typeof window !== 'undefined' && 'BroadcastChannel' in window) {
    try {
        playerChannel = new BroadcastChannel(CHANNEL_NAME);
    } catch {
        playerChannel = null;
    }
}

export function useCrossTabSync() {
    function registerHandler(onStopPlayback: () => void): void {
        stopPlaybackCallback = onStopPlayback;

        if (playerChannel && !channelHandlerRegistered) {
            channelHandlerRegistered = true;
            playerChannel.onmessage = (event: MessageEvent) => {
                if (event.data?.action === 'stop_playback') {
                    stopPlaybackCallback?.();
                }
            };
        }
    }

    function postStopPlayback(): void {
        if (playerChannel) {
            try {
                playerChannel.postMessage({ action: 'stop_playback' });
            } catch {
                // Ignore channel post errors
            }
        }
    }

    function closeChannel(): void {
        if (playerChannel) {
            try {
                playerChannel.onmessage = null;
                playerChannel.close();
            } catch {
                // Ignore close errors
            }

            playerChannel = null;
            channelHandlerRegistered = false;
            stopPlaybackCallback = null;
        }
    }

    /**
     * Release the BroadcastChannel and its handler. Idempotent — safe to call
     * on a composable that never registered a channel.
     */
    function dispose(): void {
        closeChannel();
    }

    return {
        registerHandler,
        postStopPlayback,
        closeChannel,
        dispose,
    };
}
