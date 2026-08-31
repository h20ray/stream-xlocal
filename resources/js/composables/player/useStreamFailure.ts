import { translate } from '@/lib/i18n';
import { isStreamProxyDebug } from './streamDiagnostics';
import type { PlayerState, PlayerStation } from './types';
import { usePlaybackErrorFallback } from './usePlaybackErrorFallback';
import { useStallBudget } from './useStallBudget';
import { useStreamRecovery } from './useStreamRecovery';

type Cleanup = () => void;

/** Fixed poll cadence used while the network is unreachable. */
const UNREACHABLE_RETRY_MS = 5000;

/**
 * Handles a stream that has stopped producing audio (waiting timeout, load
 * timeout, or a hard error). Either schedules a fresh recovery attempt with a
 * new stream node, or — once the retry or stall budget is exhausted — surfaces
 * a hard error and tears the stream down.
 *
 * Failures are classified by whether the network could still reach the stream
 * server:
 *
 * - `handledFailure` (network reachable): the stream server itself is
 *   suspect — drain the retry and stall budgets so a dead stream still
 *   surfaces a hard error.
 * - `unreachableFailure` (network down / not reachable — car tunnel, dead
 *   cell): neither budget drains, the player polls with a fixed cadence and
 *   self-heals the moment connectivity returns. Surfacing an error while the
 *   user drives through a tunnel is wrong — the server was never at fault.
 */
export function useStreamFailure() {
    const recovery = useStreamRecovery();
    const stallBudget = useStallBudget();
    const fallback = usePlaybackErrorFallback();

    /**
     * Terminates the stream with a hard error, releasing every timer and
     * stopping the liveness check. Shared by all budget-exhaustion paths.
     * `teardown` runs to detach the media element so a dead stream does not
     * keep playing silently after the budget is exhausted.
     */
    function hardFail(
        state: PlayerState,
        stopLiveness: Cleanup,
        teardown: Cleanup = () => {},
    ): void {
        const failedStation = state.station;
        state.error = translate('player.error');
        state.isPlaying = false;
        state.isLoading = false;

        stopLiveness();
        recovery.clearRetry();
        teardown();

        if (failedStation) {
            fallback.triggerErrorFallback(failedStation);
        }
    }

    /**
     * Schedules a recovery attempt without consuming the retry or stall budget.
     * Used while the network is unreachable so a failure that is not the stream
     * server's fault cannot drain the budgets. `recover` re-inits the stream
     * after the fixed poll delay; the reconnect guard must already be raised
     * (or is raised here) so a competing failure cannot double-schedule.
     */
    function unreachableFailure(
        state: PlayerState,
        station: PlayerStation,
        recover?: () => void,
    ): boolean {
        if (!state.station || state.station.id !== station.id) {
            return false;
        }

        // Raise the reconnect guard (a competing failure would double-schedule)
        // and poll with a fixed cadence until connectivity returns. Once
        // `playing` fires on a successful reconnect it releases the guard and
        // resets retryCount.
        recovery.raiseReconnectGuard();
        state.isLoading = true;
        state.isPlaying = true;
        state.error = translate('player.offline');

        recovery.scheduleRetry(UNREACHABLE_RETRY_MS, () => {
            if (
                state.station &&
                state.station.id === station.id &&
                recovery.getIsReconnecting()
            ) {
                recover?.();
            }
        });

        return true;
    }

    /**
     * Attempts a recovery against a stream server the network could reach.
     * Returns true when a retry was scheduled, false when the failure was
     * ignored (stale station). `recover` runs after the retry delay to re-init
     * the stream; it must release the reconnect guard itself.
     */
    function handledFailure(
        station: PlayerStation,
        state: PlayerState,
        stopLiveness: Cleanup,
        recover?: () => void,
        teardown: Cleanup = () => {},
    ): boolean {
        // Guard against a failure fired for a station the user has already
        // switched away from (stale play()/error from the previous stream).
        if (!state.station || state.station.id !== station.id) {
            return false;
        }

        // Every recovery attempt draws from the same budget so a permanently-dead
        // stream still surfaces a hard error instead of retrying forever.
        if (recovery.beginRetry() === null) {
            hardFail(state, stopLiveness, teardown);

            return false;
        }

        // A failure reached here is itself a stalled episode (waiting timeout,
        // load timeout, or error). Bank a flat penalty against the stall budget
        // so a flaky stream that never quite dies still gives up — `playing`
        // resets retryCount but not this budget.
        const exhausted = stallBudget.bankStall(stallBudget.STALL_EPISODE_MS);
        // Remember that this episode was already charged the flat penalty, so a
        // later `playing` does not bank the measured duration a second time.
        stallBudget.markEpisodePenalty();

        if (exhausted) {
            if (isStreamProxyDebug()) {
                console.warn(
                    `[StreamProxy Log] Stall budget exhausted (${stallBudget.getTotalStalledMs()}ms ≥ ${stallBudget.MAX_STALL_MS}ms) — treating stream as unplayable.`,
                );
            }

            hardFail(state, stopLiveness, teardown);

            return false;
        }

        state.isLoading = true;
        state.isPlaying = true;
        state.error = translate('player.reconnecting');

        const delay = recovery.getNextBackoffDelayMs();

        recovery.scheduleRetry(delay, () => {
            // Re-check the reconnect guard: `playing` (or a manual clearRetry)
            // may have released it while this timer was pending, meaning the
            // stream recovered on its own — don't re-init over a healthy stream.
            if (
                state.station &&
                state.station.id === station.id &&
                recovery.getIsReconnecting()
            ) {
                recover?.();
            }
        });

        return true;
    }

    return {
        hardFail,
        handledFailure,
        unreachableFailure,
    };
}
