// NOTE: These patterns are duplicated in PHP (TrackSanitizer::$broadcastJunkPatterns).
// Keep the two in lock-step — a parity fixture test (metadataSanitizer.test.ts) guards
// against drift. The JS side uses /i only (not /u): the /u flag would make `\~`
// and `\:` invalid escapes in JS, and these patterns only match ASCII delimiters
// and words, so Unicode case-folding is irrelevant here.
const BROADCAST_JUNK_PATTERNS = [
    // 1. Station prefixed with broadcast tag e.g. "[Station] - Now Playing:" or "Now Playing on Station:"
    /^(?:\[?[^\]\-\:\|]{2,35}\]?\s*[\-\:\|\~]\s*)?(?:now\s+playing|now\s+on\s+air|currently\s+playing|playing\s+now|now\s+streaming|streaming\s+now|currently\s+on\s+air|sedang\s+diputar|sedang\s+tayang|on\s+air|playing|song|track|music|lagu|np|n\.p\.)\s*(?:on\s+[^:\-\|\~]{2,35})?\s*[:\-\~\|\.]+\s*/i,
    // 2. Direct broadcast prefixes with colon, hyphen, tilde or pipe delimiter and flexible whitespace
    /^(?:now\s+playing|now\s+on\s+air|currently\s+playing|currently\s+on\s+air|now\s+streaming|streaming\s+now|sedang\s+diputar|sedang\s+tayang|playing|on\s+air|song|track|music|lagu|np|n\.p\.)\s*[:\-\~\|\.]+\s*/i,
    // 3. Trailing stream branding e.g. " - Listen live on...", " - Streaming on..."
    /\s*[\-\|\~]\s*(?:listen|stream|streaming|tune in)\s+(?:live\s+)?(?:on|at)\s+[^$\n]+/i,
];

const NOISE_PATTERNS = [
    /\s*[\(\[]official\s+(video|audio|music\s+video|lyric\s+video|hd)[\)\]]/gi,
    /\s*[\(\[]lyric\s+video[\)\]]/gi,
    /\s*[\(\[]hd[\)\]]/gi,
    /\s*[\(\[]hq[\)\]]/gi,
    /\s*[\(\[]mv[\)\]]/gi,
    /\s*[\(\[]4k[\)\]]/gi,
    /\s*-\s*official\s+(?:video|audio)/gi,
    /\s*[\(\[]\s*\balb(?:\.\s*|um\b|\b)[^)\]]*[\)\]]/gi,
    /\s*[\(\[]\s*\bost(?:\.\s*|\b)[^)\]]*[\)\]]/gi,
    /\s*[\(\[]\s*\bsingle\b(?:\s+['’]?\d{2,4})?\s*[\)\]]/gi,
    /\s*[\(\[]\s*\brec\.\s*[^)\]]*[\)\]]/gi,
    /\s*[\(\[]\s*\brel\.\s*[^)\]]*[\)\]]/gi,
    /\s*[\(\[]\s*(?:explicit|clean)(?:\s+version)?\s*[\)\]]/gi,
    /\s*[\(\[]\s*(?:(?:19|20)\d{2}\s+)?remaster(?:ed)?(?:\s+(?:19|20)\d{2})?\s*[\)\]]/gi,
    /\s*-\s*(?:(?:19|20)\d{2}\s+)?remaster(?:ed)?(?:\s+(?:19|20)\d{2})?\b/gi,
    /\s*[\(\[]\s*['’]?(?:19|20)\d{2}\s*[\)\]]/gi,
];

/**
 * Strip broadcast prefix/suffix noise (e.g. "Now Playing:", "Now On Air :", "Sedang Diputar:").
 */
export function cleanBroadcastJunk(text: string): string {
    let clean = (text || '').trim();

    for (const pattern of BROADCAST_JUNK_PATTERNS) {
        clean = clean.replace(pattern, '');
    }

    return clean.trim();
}

/**
 * Strip metadata tags like (Official Video), [HD], etc.
 */
export function stripMetadataNoise(text: string): string {
    let clean = cleanBroadcastJunk(text);

    for (const pattern of NOISE_PATTERNS) {
        clean = clean.replace(pattern, '');
    }

    return clean.replace(/\s+/g, ' ').trim();
}

/**
 * Sanitize raw title and artist metadata into clean presentation format for the player.
 */
export function sanitizeTrackMetadata(
    rawTitle?: string | null,
    rawArtist?: string | null,
): { title: string; artist: string } {
    let cleanTitle = stripMetadataNoise(rawTitle || '');
    let cleanArtist = stripMetadataNoise(rawArtist || '');

    // Normalize artist separators like [+] or + into &
    cleanArtist = cleanArtist
        .replace(/\s*\[\+\]\s*/gi, ' & ')
        .replace(/\s+\+\s+/g, ' & ')
        .replace(/\s*&\s*/g, ' & ')
        .trim();

    // If title contains "Artist - Title" and artist is redundant or empty
    const dashMatch = cleanTitle.match(/^(.+?)\s*-\s*(.+)$/);

    if (dashMatch) {
        const prefix = dashMatch[1].trim();
        const suffix = dashMatch[2].trim();

        const lowerPrefix = prefix.toLowerCase();
        const lowerArtist = cleanArtist.toLowerCase();
        const lowerRawArtist = (rawArtist || '').trim().toLowerCase();

        if (
            cleanArtist &&
            (lowerPrefix === lowerArtist || lowerPrefix === lowerRawArtist)
        ) {
            cleanTitle = suffix;
        } else if (
            !cleanArtist ||
            ['unknown', 'offline', 'unknown artist', ''].includes(lowerArtist)
        ) {
            cleanArtist = prefix;
            cleanTitle = suffix;
        }
    }

    return {
        title: cleanTitle,
        artist: cleanArtist,
    };
}
