/**
 * Wall-clock cap on cumulative buffering stalls for one station session.
 *
 * A flaky-but-alive stream (RadioJar CDN bursts, dead nodes) repeatedly fires
 * `waiting` → `playing`, and every `playing` resets `retryCount` — so the
 * retry budget never accumulates and the player keeps re-requesting forever
 * instead of surfacing an error. This budget is the counterweight: stall time
 * is accumulated per station session (not reset by `playing`), and once it
 * exceeds the cap the stream is treated as unplayable.
 */
const MAX_STALL_MS = 30000;

/**
 * Flat penalty banked per recovery attempt. Approximates the wall-clock length
 * of a stalled episode so waiting/load-timeout/error failures, which can recur
 * without `playing` ever resetting the budget, still drain the stall budget and
 * eventually surface a hard error.
 */
const STALL_EPISODE_MS = 8000;

let stallBudgetMs = 0;

/**
 * True while the current stall episode has already been charged the flat
 * STALL_EPISODE_MS penalty (a recovery attempt). A later `playing` must not
 * bank the measured stall duration again — otherwise one failed-and-recovered
 * episode would be double-charged and exhaust the budget prematurely.
 */
let episodePenaltyBanked = false;

export function useStallBudget() {
    function bankStall(ms: number): boolean {
        stallBudgetMs += ms;

        return stallBudgetMs >= MAX_STALL_MS;
    }

    function resetStall(): void {
        stallBudgetMs = 0;
        episodePenaltyBanked = false;
    }

    function getTotalStalledMs(): number {
        return stallBudgetMs;
    }

    /** Marks the current episode as already charged the flat penalty. */
    function markEpisodePenalty(): void {
        episodePenaltyBanked = true;
    }

    /** Consumes (and clears) the episode-penalty flag for the current episode. */
    function consumeEpisodePenalty(): boolean {
        const banked = episodePenaltyBanked;
        episodePenaltyBanked = false;

        return banked;
    }

    /** Starts a fresh episode (called on each `waiting` event). */
    function resetEpisodePenalty(): void {
        episodePenaltyBanked = false;
    }

    return {
        MAX_STALL_MS,
        STALL_EPISODE_MS,
        bankStall,
        resetStall,
        getTotalStalledMs,
        markEpisodePenalty,
        consumeEpisodePenalty,
        resetEpisodePenalty,
    };
}
