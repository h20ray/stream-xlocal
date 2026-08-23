export interface DurationKeys {
    hShort: string;
    mShort: string;
}

/**
 * Format a number of seconds as a compact `Hh Mm` / `Mm` duration string.
 *
 * The unit suffixes are locale-specific, so the caller supplies the i18n keys
 * (e.g. `rewards.hub.h_short`, `rewards.admin.m_short`) and a translate
 * function. Accepting the keys keeps the helper namespace-agnostic.
 */
export function formatDuration(
    seconds: number,
    translate: (key: string) => string,
    keys: DurationKeys,
): string {
    const hrs = Math.floor(seconds / 3600);
    const mins = Math.floor((seconds % 3600) / 60);

    if (hrs > 0) {
        return `${hrs}${translate(keys.hShort)} ${mins}${translate(keys.mShort)}`;
    }

    return `${mins}${translate(keys.mShort)}`;
}
