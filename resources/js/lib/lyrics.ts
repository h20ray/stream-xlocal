/**
 * LRC lyrics parsing utilities used by the player.
 */

export interface LyricLine {
    time: number;
    text: string;
}

// Matches both mm:ss(.mmm) and hh:mm:ss(.mmm) LRC timestamps.
const LRC_TIME_REGEX =
    /\[(?:(\d{1,3}):)?(\d{1,2}):(\d{1,2})(?:[.:](\d{1,3}))?\]/g;

const LRC_TAG_REGEX = /^\[([a-z]{2,5}):(.*)\]/i;

/**
 * Parse raw LRC content into synced lyric lines. Returns null when the content
 * has no timestamps (plain text) or when all timestamps are identical.
 */
export function parseLyrics(raw: string): LyricLine[] | null {
    if (!raw) {
        return null;
    }

    const hasTimestamps = LRC_TIME_REGEX.test(raw);

    if (!hasTimestamps) {
        return null;
    }

    const lines = raw.split('\n');
    const result: LyricLine[] = [];

    // Reset the shared global regex before the loop: LRC_TIME_REGEX.test(raw)
    // above left lastIndex past the first match, and matchAll()/exec() both
    // honour that starting offset — a nonzero lastIndex makes every line's
    // match search begin mid-string and silently drop timestamps.
    LRC_TIME_REGEX.lastIndex = 0;

    for (const line of lines) {
        // Use matchAll (which internally clones the regex and does not mutate
        // the shared LRC_TIME_REGEX.lastIndex) instead of a bare exec: exec
        // carries lastIndex across lines, so a line whose timestamp does not
        // start at index 0 (leading whitespace) is skipped and every following
        // line drifts by one match.
        const matches = line.matchAll(LRC_TIME_REGEX);
        const first = matches.next().value;

        if (first) {
            const hours = first[1] ? parseInt(first[1], 10) : 0;
            const minutes = parseInt(first[2], 10);
            const seconds = parseInt(first[3], 10);
            const msStr = first[4] || '0';
            const milliseconds = parseInt(msStr, 10);
            const time =
                hours * 3600 +
                minutes * 60 +
                seconds +
                milliseconds /
                    (msStr.length === 3 ? 1000 : msStr.length === 2 ? 100 : 10);

            let text = line.replace(LRC_TIME_REGEX, '').trim();
            text = text
                .replace(/\bundefined\b/gi, '')
                .replace(/\s+/g, ' ')
                .trim();

            if (!LRC_TAG_REGEX.test(line.trim())) {
                result.push({ time, text });
            }
        }
    }

    const sorted = result.sort((a, b) => a.time - b.time);

    if (sorted.length > 1) {
        const firstTime = sorted[0].time;

        if (sorted.every((line) => line.time === firstTime)) {
            return null;
        }
    }

    return sorted;
}

/**
 * Strip timestamps and metadata tags from raw LRC content, leaving plain text.
 */
export function cleanPlainLyrics(raw: string): string {
    if (!raw) {
        return '';
    }

    const lines = raw.split('\n');
    const cleanedLines = [];

    for (const line of lines) {
        if (LRC_TAG_REGEX.test(line.trim())) {
            continue;
        }

        const cleanedLine = line.replace(LRC_TIME_REGEX, '').trim();
        cleanedLines.push(cleanedLine);
    }

    return cleanedLines
        .join('\n')
        .replace(/\bundefined\b/gi, '')
        .replace(/[ \t]+/g, ' ')
        .trim();
}

/**
 * Extract [ti:] / [ar:] / [al:] metadata tags from raw LRC content.
 */
export function parseLyricMetadata(raw: string): {
    title?: string;
    artist?: string;
    album?: string;
} {
    if (!raw) {
        return {};
    }

    const metadata: { title?: string; artist?: string; album?: string } = {};
    const lines = raw.split('\n');

    for (const line of lines) {
        const match = LRC_TAG_REGEX.exec(line.trim());

        if (match) {
            const tag = match[1].toLowerCase();
            const value = match[2].trim();

            if (tag === 'ti') {
                metadata.title = value;
            } else if (tag === 'ar') {
                metadata.artist = value;
            } else if (tag === 'al') {
                metadata.album = value;
            }
        }
    }

    return metadata;
}
