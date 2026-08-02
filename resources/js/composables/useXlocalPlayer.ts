import { EffectScope } from 'vue';
import { translate } from '@/lib/i18n';
import { state, toRelativeUrl } from './player/types';
import type { PlayerMetadata, PlayerStation, PlayerState } from './player/types';
import { useAudioLiveness } from './player/useAudioLiveness';
import { useAudioPlayback } from './player/useAudioPlayback';
import { useCrossTabSync } from './player/useCrossTabSync';
import { usePlayerMetadata } from './player/usePlayerMetadata';

export { state, toRelativeUrl };
export type { PlayerStation, PlayerMetadata, PlayerState };

const playback = useAudioPlayback();
const liveness = useAudioLiveness();
const crossTab = useCrossTabSync();
const metadata = usePlayerMetadata();

// The lyrics watcher is scoped to its own effect scope so it can be stopped
// independently of any component lifecycle (the player is a module singleton).
let lyricsEffectScope: EffectScope | null = null;

function watchLyricsScoped(): void {
    stopLyricsWatcher();

    lyricsEffectScope = new EffectScope();
    lyricsEffectScope.run(() => {
        metadata.watchLyrics(state);
    });
}

function stopLyricsWatcher(): void {
    lyricsEffectScope?.stop();
    lyricsEffectScope = null;
}

// Setup network online/offline listeners
liveness.setupNetworkListeners(
    () => {
        if (state.station && (state.error || playback.getIsReconnecting())) {
            playback.clearRetry(() => liveness.stopLivenessCheck());
            playback.initAudio(state.station, state, () => liveness.stopLivenessCheck());
        }
    },
    () => {
        if (state.station && state.isPlaying) {
            state.isLoading = true;
            state.error = translate('player.offline');

            const audio = playback.getAudio();

            if (audio) {
                try {
                    audio.pause();
                } catch {
                    // Ignore pause errors
                }
            }
        }
    },
);

function normalizeStation(station: PlayerStation): PlayerStation {
    return {
        ...station,
        logoUrl: toRelativeUrl(station.logoUrl),
        coverUrl: toRelativeUrl(station.coverUrl),
        cachedArtworkUrl: toRelativeUrl(station.cachedArtworkUrl),
        supportsRequests: station.supportsRequests ?? false,
        lyricsEnabled: station.lyricsEnabled ?? false,
        requestLocationRestrictionEnabled:
            station.requestLocationRestrictionEnabled ?? false,
        latitude: station.latitude ?? null,
        longitude: station.longitude ?? null,
        radiusMeters: station.radiusMeters ?? null,
    };
}

export function useXlocalPlayer() {
    crossTab.registerHandler(() => {
        if (state.isPlaying) {
            pause();
        }
    });

    function play(station: PlayerStation): void {
        crossTab.postStopPlayback();

        const isSameStation = state.station?.id === station.id;
        const oldMetadata = { ...state.metadata };

        stop();

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isLoading = true;
        state.error = null;

        const initTitle = station.initialTitle ?? '';
        const initArtist = station.initialArtist ?? '';

        state.metadata =
            isSameStation && oldMetadata.title
                ? oldMetadata
                : {
                      title: initTitle,
                      artist: initArtist,
                      artworkUrl:
                          normalized.cachedArtworkUrl ??
                          normalized.coverUrl ??
                          normalized.logoUrl,
                      listeners: station.listeners ?? 0,
                      playedAt: null,
                      duration: null,
                      lyrics: null,
                  };

        watchLyricsScoped();

        playback.initAudio(
            normalized,
            state,
            () => liveness.stopLivenessCheck(),
            (st) =>
                liveness.startLivenessCheck(
                    st,
                    playback.getAudio,
                    () => state.isPlaying,
                    (failedSt) =>
                        playback.handleStreamFailure(failedSt, state, () =>
                            liveness.stopLivenessCheck(),
                        ),
                ),
        );

        metadata.startMetadata(
            normalized,
            state,
            playback.getAudio,
            () => {
                if (state.station) {
                    playback.handleStreamFailure(state.station, state, () =>
                        liveness.stopLivenessCheck(),
                    );
                }
            },
        );
    }

    function load(station: PlayerStation): void {
        if (state.station?.id === station.id) {
            return;
        }

        // Cancel previous station's retries/polls before loading new station
        playback.clearRetry(() => liveness.stopLivenessCheck());
        metadata.stopMetadata();

        const normalized = normalizeStation(station);

        state.station = normalized;
        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;

        const initTitle = station.initialTitle ?? '';
        const initArtist = station.initialArtist ?? '';

        state.metadata = {
            title: initTitle,
            artist: initArtist,
            artworkUrl: normalized.cachedArtworkUrl ?? normalized.logoUrl,
            listeners: station.listeners ?? 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };

        watchLyricsScoped();
        metadata.startMetadata(
            normalized,
            state,
            playback.getAudio,
            () => {
                if (state.station) {
                    playback.handleStreamFailure(state.station, state, () =>
                        liveness.stopLivenessCheck(),
                    );
                }
            },
        );
    }

    function pause(): void {
        playback.pausePlayback(state, () => liveness.stopLivenessCheck());
        metadata.stopMetadata();
    }

    function resume(): void {
        playback.clearRetry(() => liveness.stopLivenessCheck());
        crossTab.postStopPlayback();

        playback.resumePlayback(
            state,
            () => liveness.stopLivenessCheck(),
            (st) => metadata.startMetadata(st, state, playback.getAudio),
            (st) => play(st),
        );
    }

    function stop(): void {
        playback.stopPlayback(state, () => liveness.stopLivenessCheck());
        metadata.stopMetadata();

        state.isDucked = false;
        state.lyricsLoading = false;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };
        state.station = null;
        state.isFullscreen = false;
    }

    /**
     * Tear down the whole player: stop playback, close the metadata stream,
     * release the cross-tab channel, and stop the lyrics watcher. Intended for
     * the layout's unmount (SPA page teardown); restores the module state so a
     * later mount starts clean.
     */
    function dispose(): void {
        playback.dispose();
        liveness.dispose();
        metadata.dispose();
        crossTab.dispose();
        stopLyricsWatcher();

        state.isPlaying = false;
        state.isLoading = false;
        state.error = null;
        state.isDucked = false;
        state.isExpanded = false;
        state.isFullscreen = false;
        state.lyricsLoading = false;
        state.metadata = {
            title: '',
            artist: '',
            artworkUrl: null,
            listeners: 0,
            playedAt: null,
            duration: null,
            lyrics: null,
        };
        state.station = null;
    }

    function setVolume(v: number): void {
        playback.setVolume(v, state);
    }

    function toggleMute(): void {
        playback.toggleMute(state);
    }

    function duck(): void {
        playback.duck(state);
    }

    function unDuck(): void {
        playback.unDuck(state);
    }

    function toggleExpanded(): void {
        state.isExpanded = !state.isExpanded;

        if (!state.isExpanded) {
            state.isFullscreen = false;
        }
    }

    function toggleFullscreen(): void {
        state.isFullscreen = !state.isFullscreen;
    }

    function isStationPlaying(id: number | string): boolean {
        return Boolean(state.station) && String(state.station?.id) === String(id) && state.isPlaying;
    }

    function isStationLoading(id: number | string): boolean {
        return Boolean(state.station) && String(state.station?.id) === String(id) && state.isLoading;
    }

    function retryLyrics(): Promise<void> {
        return metadata.retryLyrics(state);
    }

    return {
        state,
        play,
        pause,
        resume,
        stop,
        load,
        dispose,
        setVolume,
        toggleMute,
        duck,
        unDuck,
        toggleExpanded,
        toggleFullscreen,
        isStationPlaying,
        isStationLoading,
        retryLyrics,
    };
}

export { useXlocalPlayer as usePlayerStore };
