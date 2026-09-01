import type { TonalPalette } from '@material/material-color-utilities';
import { hexFromArgb } from '@material/material-color-utilities';

const STANDARD_TONES = [
    0, 10, 20, 30, 40, 50, 60, 70, 80, 90, 95, 98, 99, 100,
] as const;

export function paletteToTones(palette: TonalPalette): Record<number, string> {
    const res: Record<number, string> = {};

    for (const t of STANDARD_TONES) {
        res[t] = hexFromArgb(palette.tone(t));
    }

    return res;
}
