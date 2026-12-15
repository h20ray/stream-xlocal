import { describe, expect, it } from 'vitest';
import {
    ANDORU_M3_EMBLEM_ICONS,
    buildIconEmblemSvg,
    buildMonogramEmblemSvg,
    generateStationMonogram,
    resolveEmblemColors,
} from '../andoruM3EmblemGenerator';

describe('andoruM3EmblemGenerator', () => {
    it('generates expected station monograms', () => {
        expect(generateStationMonogram('Gen KU')).toBe('GKU');
        expect(generateStationMonogram('Prambors FM')).toBe('PFM');
        expect(generateStationMonogram('Jateng Radio')).toBe('JR');
        expect(generateStationMonogram('Hard Rock FM')).toBe('HRF');
        expect(generateStationMonogram('Gen')).toBe('GEN');
        expect(generateStationMonogram('FM Jakarta')).toBe('FMJ');
        expect(generateStationMonogram('')).toBe('FM');
        expect(generateStationMonogram(null)).toBe('FM');
    });

    it('builds valid monogram SVGs with dynamic sizing, shapes, and XML escaping', () => {
        const colors = resolveEmblemColors({}, true, 'squircle');
        const svg3 = buildMonogramEmblemSvg('gku', 'squircle', colors);
        expect(svg3).toContain('viewBox="0 0 512 512"');
        expect(svg3).toContain('<rect x="24" y="24"');
        expect(svg3).toContain('font-size="152"');
        expect(svg3).toContain('>GKU</text>');

        const svgEscaped = buildMonogramEmblemSvg('A&B', 'circle', colors);
        expect(svgEscaped).toContain('<circle cx="256" cy="256" r="232"');
        expect(svgEscaped).toContain('>A&amp;B</text>');

        const svgNone = buildMonogramEmblemSvg('X', 'none', colors);
        expect(svgNone).not.toContain('<rect');
        expect(svgNone).not.toContain('<circle');
        expect(svgNone).toContain('font-size="240"');
    });

    it('builds valid icon SVGs for all supported emblem icons', () => {
        const colors = resolveEmblemColors({}, false, 'squircle');

        for (const icon of ANDORU_M3_EMBLEM_ICONS) {
            const svg = buildIconEmblemSvg(icon.id, 'squircle', colors);
            expect(svg).toContain('viewBox="0 0 512 512"');
            expect(svg).toContain(icon.paths);
        }

        const noneSvg = buildIconEmblemSvg('radio', 'none', colors);
        expect(noneSvg).toContain('width="360" height="360"');
    });
});
