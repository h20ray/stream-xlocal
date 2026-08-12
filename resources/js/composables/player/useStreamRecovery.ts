import { useStallBudget } from './useStallBudget';

const MAX_RETRIES = 3;
const INITIAL_RETRY_DELAY_MS = 2000;
const MAX_RETRY_DELAY_MS = 30000;

let retryCount = 0;
let retryTimer: ReturnType<typeof setTimeout> | null = null;
let pendingRetryCallback: (() => void) | null = null;
let loadTimeout: ReturnType<typeof setTimeout> | null = null;
let isReconnecting = false;

/**
 * Owns the retry / load-timeout scheduling state for stream recovery. Keeps
 * timers, the reconnect guard, and the retry budget in one place so the
 * failure handler can drain them cleanly without touching media-element internals.
 */
export function useStreamRecovery() {
    const stallBudget = useStallBudget();

    function clearLoadTimeout(): void {
        if (loadTimeout !== null) {
            clearTimeout(loadTimeout);
            loadTimeout = null;
        }
    }

    function clearRetry(
        stopLiveness?: () => void,
        preserveRetryCount = false,
    ): void {
        if (retryTimer !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        pendingRetryCallback = null;

        if (!preserveRetryCount) {
            retryCount = 0;
            // Fresh station session (or manual stop) — start with a clean stall budget.
            stallBudget.resetStall();
        }

        isReconnecting = false;
        stopLiveness?.();
    }

    function releaseReconnect(): void {
        isReconnecting = false;
    }

    /**
     * Raises the reconnect guard without consuming the retry budget. Used by the
     * failure handler while the device is offline so a subsequent failure cannot
     * schedule a competing retry.
     */
    function raiseReconnectGuard(): void {
        isReconnecting = true;
    }

    /**
     * Resets the retry counter after a successful 'playing' event.
     */
    function resetRetryCount(): void {
        retryCount = 0;
    }

    function getRetryTimer(): boolean {
        return retryTimer !== null;
    }

    function getLoadTimeout(): boolean {
        return loadTimeout !== null;
    }

    function getIsReconnecting(): boolean {
        return isReconnecting;
    }

    function getRetryCount(): number {
        return retryCount;
    }

    /**
     * Returns the exponential backoff delay in ms based on current retry count.
     */
    function getNextBackoffDelayMs(): number {
        const attempt = Math.max(1, retryCount);

        return Math.min(
            INITIAL_RETRY_DELAY_MS * Math.pow(2, attempt - 1),
            MAX_RETRY_DELAY_MS,
        );
    }

    function startLoadTimeout(onTimeout: () => void, timeoutMs = 10000): void {
        clearLoadTimeout();
        loadTimeout = setTimeout(() => {
            loadTimeout = null;
            onTimeout();
        }, timeoutMs);
    }

    /**
     * Begins a recovery attempt. Returns the new retry count when the budget
     * permits, or null once MAX_RETRIES has been reached (caller should hard fail).
     */
    function beginRetry(): number | null {
        if (retryCount >= MAX_RETRIES) {
            return null;
        }

        retryCount++;
        isReconnecting = true;

        return retryCount;
    }

    /**
     * Clears any pending retry and schedules a new one after `delayMs`.
     */
    function scheduleRetry(delayMs: number, onFire: () => void): void {
        if (retryTimer !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        pendingRetryCallback = onFire;
        retryTimer = setTimeout(() => {
            retryTimer = null;
            const cb = pendingRetryCallback;
            pendingRetryCallback = null;
            cb?.();
        }, delayMs);
    }

    /**
     * Interrupts any pending backoff timer and immediately fires the scheduled
     * recovery callback. Returns true if a pending retry was triggered instantly.
     */
    function triggerInstantRetry(): boolean {
        if (retryTimer !== null && pendingRetryCallback !== null) {
            clearTimeout(retryTimer);
            retryTimer = null;

            const cb = pendingRetryCallback;
            pendingRetryCallback = null;

            cb();

            return true;
        }

        return false;
    }

    return {
        MAX_RETRIES,
        INITIAL_RETRY_DELAY_MS,
        MAX_RETRY_DELAY_MS,
        clearLoadTimeout,
        clearRetry,
        releaseReconnect,
        raiseReconnectGuard,
        getRetryTimer,
        getLoadTimeout,
        getIsReconnecting,
        getRetryCount,
        getNextBackoffDelayMs,
        startLoadTimeout,
        beginRetry,
        scheduleRetry,
        triggerInstantRetry,
        resetRetryCount,
    };
}
