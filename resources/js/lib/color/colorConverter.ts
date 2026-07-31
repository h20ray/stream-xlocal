export interface HSL {
    h: number;
    s: number;
    l: number;
}

export function rgbToHsl(r: number, g: number, b: number): HSL {
    const rn = r / 255;
    const gn = g / 255;
    const bn = b / 255;
    const max = Math.max(rn, gn, bn);
    const min = Math.min(rn, gn, bn);
    const l = (max + min) / 2;

    if (max === min) {
        return { h: 0, s: 0, l };
    }

    const d = max - min;
    const s = l > 0.5 ? d / (2 - max - min) : d / (max + min);

    let h = 0;

    switch (max) {
        case rn:
            h = ((gn - bn) / d + (gn < bn ? 6 : 0)) / 6;
            break;
        case gn:
            h = ((bn - rn) / d + 2) / 6;
            break;
        case bn:
            h = ((rn - gn) / d + 4) / 6;
            break;
    }

    return { h, s, l };
}

export function hslToHex(h: number, s: number, l: number): string {
    const a = s * Math.min(l, 1 - l);
    const f = (n: number): string => {
        const k = (n + h * 12) % 12;
        const c = l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));

        return Math.round(255 * c)
            .toString(16)
            .padStart(2, '0');
    };

    return `#${f(0)}${f(8)}${f(4)}`;
}

export function hexToRgb(
    hex: string,
): { r: number; g: number; b: number } | null {
    const m = hex.match(/^#([0-9a-f]{3,8})$/i)?.[1];

    if (!m) {
        return null;
    }

    const full =
        m.length === 3
            ? m
                  .split('')
                  .map((c) => c + c)
                  .join('')
            : m.padEnd(6, '0');

    return {
        r: parseInt(full.slice(0, 2), 16),
        g: parseInt(full.slice(2, 4), 16),
        b: parseInt(full.slice(4, 6), 16),
    };
}

export function colorToRgb(
    colorStr: string,
): { r: number; g: number; b: number } | null {
    if (!colorStr) {
        return null;
    }

    const cleanStr = colorStr.trim();

    if (cleanStr.toLowerCase().startsWith('rgb')) {
        const match = cleanStr.match(
            /rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)/i,
        );

        if (match) {
            return {
                r: Math.min(255, Math.max(0, Math.round(parseFloat(match[1])))),
                g: Math.min(255, Math.max(0, Math.round(parseFloat(match[2])))),
                b: Math.min(255, Math.max(0, Math.round(parseFloat(match[3])))),
            };
        }
    }

    const hslMatch = cleanStr.match(
        /^(?:hsla?\(\s*)?([\d.]+)[,\s]+([\d.]+)%?[,\s]+([\d.]+)%?\)?$/i,
    );

    if (
        hslMatch &&
        (cleanStr.toLowerCase().startsWith('hsl') || cleanStr.includes('%'))
    ) {
        const h = parseFloat(hslMatch[1]) / 360;
        const s = parseFloat(hslMatch[2]) / 100;
        const l = parseFloat(hslMatch[3]) / 100;

        const a = s * Math.min(l, 1 - l);
        const f = (n: number): number => {
            const k = (n + h * 12) % 12;
            const c = l - a * Math.max(-1, Math.min(k - 3, 9 - k, 1));

            return Math.round(255 * c);
        };

        return { r: f(0), g: f(8), b: f(4) };
    }

    return hexToRgb(cleanStr);
}
