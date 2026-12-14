import type { AndoruM3WallpaperOptions } from '../andoruM3WallpaperEngine';
import {
    drawRoundedRect,
    getAndoruM3ThemeRoles,
    getArtisticPalette,
    scalePx,
} from './utils';

interface BentoTile {
    col: number;
    row: number;
    colSpan: number;
    rowSpan: number;
}

function buildAsymmetricBentoGrid(
    cols: number,
    rows: number,
    prng: () => number,
): BentoTile[] {
    const occupied = Array.from({ length: rows }, () =>
        Array<boolean>(cols).fill(false),
    );
    const tiles: BentoTile[] = [];

    const canPlace = (c: number, r: number, cw: number, rh: number) => {
        if (c + cw > cols || r + rh > rows) {
            return false;
        }

        for (let rr = r; rr < r + rh; rr++) {
            for (let cc = c; cc < c + cw; cc++) {
                if (occupied[rr][cc]) {
                    return false;
                }
            }
        }

        return true;
    };

    const mark = (c: number, r: number, cw: number, rh: number) => {
        for (let rr = r; rr < r + rh; rr++) {
            for (let cc = c; cc < c + cw; cc++) {
                occupied[rr][cc] = true;
            }
        }
    };

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            if (occupied[r][c]) {
                continue;
            }

            const roll = prng();
            let cw = 1;
            let rh = 1;

            if (roll < 0.2 && canPlace(c, r, 2, 2)) {
                cw = 2;
                rh = 2;
            } else if (roll < 0.48 && canPlace(c, r, 2, 1)) {
                cw = 2;
                rh = 1;
            } else if (roll < 0.72 && canPlace(c, r, 1, 2)) {
                cw = 1;
                rh = 2;
            }

            mark(c, r, cw, rh);
            tiles.push({ col: c, row: r, colSpan: cw, rowSpan: rh });
        }
    }

    return tiles;
}

/**
 * Bento Mosaic: True asymmetric architectural bento grid with tonal elevation.
 */
export function renderBentoMosaic(
    ctx: CanvasRenderingContext2D,
    width: number,
    height: number,
    options: AndoruM3WallpaperOptions,
    prng: () => number,
): void {
    const roles = getAndoruM3ThemeRoles(options);
    const artistic = getArtisticPalette(options);

    ctx.fillStyle = artistic.baseStart;
    ctx.fillRect(0, 0, width, height);

    const isPortrait = height > width;
    const cols = isPortrait ? 4 : 6;
    const rows = isPortrait ? 6 : 4;
    const gutter = scalePx(width, height, 22);
    const cellW = (width - gutter * (cols + 1)) / cols;
    const cellH = (height - gutter * (rows + 1)) / rows;
    const radius = scalePx(width, height, 28);
    const borderW = scalePx(width, height, 1.5);

    const tilePalettes = [
        [roles.surfaceContainerLow.hex, roles.surfaceContainer.hex],
        [roles.surfaceContainer.hex, roles.surfaceContainerHigh.hex],
        [artistic.deep, artistic.mid],
        [roles.primaryContainer.hex, artistic.deep],
        [roles.secondaryContainer.hex, artistic.accent1],
        [roles.tertiaryContainer.hex, artistic.accent2],
    ];

    const tiles = buildAsymmetricBentoGrid(cols, rows, prng);

    ctx.save();

    for (const tile of tiles) {
        const x = gutter + tile.col * (cellW + gutter);
        const y = gutter + tile.row * (cellH + gutter);
        const w = tile.colSpan * cellW + (tile.colSpan - 1) * gutter;
        const h = tile.rowSpan * cellH + (tile.rowSpan - 1) * gutter;

        const pair = tilePalettes[Math.floor(prng() * tilePalettes.length)];
        const grad = ctx.createLinearGradient(x, y, x + w, y + h);
        grad.addColorStop(0, pair[0]);
        grad.addColorStop(1, pair[1]);

        ctx.globalAlpha = tile.colSpan > 1 || tile.rowSpan > 1 ? 0.92 : 0.78;
        ctx.fillStyle = grad;
        ctx.beginPath();
        drawRoundedRect(ctx, x, y, w, h, radius);
        ctx.fill();

        ctx.globalAlpha = options.isDark ? 0.22 : 0.35;
        ctx.strokeStyle = roles.outlineVariant.hex;
        ctx.lineWidth = borderW;
        ctx.stroke();
    }

    ctx.restore();
}
