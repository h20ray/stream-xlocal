import type { AndoruM3SchemeRoles } from './andoruM3Scheme';

export type AndoruM3LogoSourceMode = 'upload' | 'monogram' | 'icon';
export type AndoruM3EmblemShape = 'squircle' | 'circle' | 'none';
export type AndoruM3EmblemIconId =
    | 'radio'
    | 'mic'
    | 'headphones'
    | 'music'
    | 'disc'
    | 'waves'
    | 'podcast'
    | 'speaker'
    | 'sparkles'
    | 'flame'
    | 'zap'
    | 'globe';

export interface AndoruM3EmblemColors {
    fillHex: string;
    foregroundHex: string;
    ringHex?: string;
}

export interface AndoruM3EmblemIconDef {
    id: AndoruM3EmblemIconId;
    paths: string;
}

export const ANDORU_M3_EMBLEM_ICONS: AndoruM3EmblemIconDef[] = [
    {
        id: 'radio',
        paths: '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
    },
    {
        id: 'mic',
        paths: '<path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/>',
    },
    {
        id: 'headphones',
        paths: '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>',
    },
    {
        id: 'music',
        paths: '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
    },
    {
        id: 'disc',
        paths: '<circle cx="12" cy="12" r="10"/><path d="M6 12c0-1.7.7-3.2 1.8-4.2"/><circle cx="12" cy="12" r="2"/><path d="M18 12c0 1.7-.7 3.2-1.8 4.2"/>',
    },
    {
        id: 'waves',
        paths: '<path d="M2 10v3"/><path d="M6 6v11"/><path d="M10 3v18"/><path d="M14 8v7"/><path d="M18 5v13"/><path d="M22 10v3"/>',
    },
    {
        id: 'podcast',
        paths: '<path d="M16.85 18.58a9 9 0 1 0-9.7 0"/><path d="M8 14a5 5 0 1 1 8 0"/><circle cx="12" cy="11" r="1"/><path d="M13 17a1 1 0 1 0-2 0l.5 4.5a.5.5 0 1 0 1 0Z"/>',
    },
    {
        id: 'speaker',
        paths: '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M12 6h.01"/><circle cx="12" cy="14" r="4"/><path d="M12 14h.01"/>',
    },
    {
        id: 'sparkles',
        paths: '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>',
    },
    {
        id: 'flame',
        paths: '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
    },
    {
        id: 'zap',
        paths: '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
    },
    {
        id: 'globe',
        paths: '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    },
];

function escapeXml(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
}

/**
 * Generates a short uppercase monogram from a station name.
 * Examples: "Gen KU" -> "GKU", "Prambors FM" -> "PFM", "Jateng Radio" -> "JR".
 */
export function generateStationMonogram(
    name: string | null | undefined,
    maxLength = 4,
): string {
    const trimmed = (name ?? '').trim();

    if (!trimmed) {
        return 'FM';
    }

    const tokens = trimmed
        .split(/[\s\-_./|]+/)
        .map((t) => t.replace(/[^a-zA-Z0-9]/g, ''))
        .filter((t) => t.length > 0);

    if (tokens.length === 0) {
        return 'FM';
    }

    if (tokens.length === 1) {
        return tokens[0].slice(0, Math.min(3, tokens[0].length)).toUpperCase();
    }

    if (tokens.length === 2) {
        const [first, second] = tokens;
        const isShortCaps = (token: string) =>
            token.length <= 3 && /^[A-Z0-9]+$/.test(token);

        if (isShortCaps(second)) {
            return `${first[0].toUpperCase()}${second}`.slice(0, maxLength);
        }

        if (isShortCaps(first)) {
            return `${first}${second[0].toUpperCase()}`.slice(0, maxLength);
        }

        return `${first[0]}${second[0]}`.toUpperCase().slice(0, maxLength);
    }

    return tokens
        .slice(0, Math.min(3, maxLength))
        .map((t) => t[0].toUpperCase())
        .join('');
}

export function resolveEmblemColors(
    roles: Partial<AndoruM3SchemeRoles>,
    isDark: boolean,
    shape: AndoruM3EmblemShape,
): AndoruM3EmblemColors {
    const fillHex =
        roles.primaryContainer?.hex ??
        roles.primary?.hex ??
        (isDark ? '#4f378b' : '#eaddff');

    const foregroundHex =
        shape === 'none'
            ? (roles.onSurface?.hex ?? (isDark ? '#f5eff7' : '#1d1b20'))
            : (roles.onPrimaryContainer?.hex ??
              (isDark ? '#eaddff' : '#21005d'));

    const ringHex = roles.primary?.hex ?? foregroundHex;

    return { fillHex, foregroundHex, ringHex };
}

function renderShapeLayer(
    shape: AndoruM3EmblemShape,
    colors: AndoruM3EmblemColors,
): string {
    if (shape === 'none') {
        return '';
    }

    const ring = colors.ringHex ?? colors.foregroundHex;

    if (shape === 'circle') {
        return `<circle cx="256" cy="256" r="232" fill="${colors.fillHex}"/><circle cx="256" cy="256" r="228" fill="none" stroke="${ring}" stroke-opacity="0.22" stroke-width="6"/>`;
    }

    return `<rect x="24" y="24" width="464" height="464" rx="112" fill="${colors.fillHex}"/><rect x="27" y="27" width="458" height="458" rx="109" fill="none" stroke="${ring}" stroke-opacity="0.22" stroke-width="6"/>`;
}

export function buildMonogramEmblemSvg(
    text: string,
    shape: AndoruM3EmblemShape,
    colors: AndoruM3EmblemColors,
): string {
    const clean = (text || '').trim().toUpperCase().slice(0, 4) || 'FM';
    const fontSizeMap: Record<number, number> = {
        1: 240,
        2: 196,
        3: 152,
        4: 122,
    };
    const fontSize = fontSizeMap[clean.length] ?? 122;
    const shapeLayer = renderShapeLayer(shape, colors);
    const escaped = escapeXml(clean);

    return `<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512">${shapeLayer}<text x="256" y="256" fill="${colors.foregroundHex}" font-family="'Instrument Sans', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif" font-size="${fontSize}" font-weight="800" letter-spacing="-0.03em" text-anchor="middle" dominant-baseline="central">${escaped}</text></svg>`;
}

export function buildIconEmblemSvg(
    iconId: AndoruM3EmblemIconId,
    shape: AndoruM3EmblemShape,
    colors: AndoruM3EmblemColors,
): string {
    const icon =
        ANDORU_M3_EMBLEM_ICONS.find((item) => item.id === iconId) ??
        ANDORU_M3_EMBLEM_ICONS[0];
    const shapeLayer = renderShapeLayer(shape, colors);
    const box = shape === 'none' ? 360 : 288;
    const offset = (512 - box) / 2;

    return `<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" viewBox="0 0 512 512">${shapeLayer}<svg x="${offset}" y="${offset}" width="${box}" height="${box}" viewBox="0 0 24 24" fill="none" stroke="${colors.foregroundHex}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${icon.paths}</svg></svg>`;
}
