import { describe, expect, it } from 'vitest';
import {
    normalizeSvgString,
    svgStringToDataUrl,
} from '../andoruM3SvgNormalizer';

describe('andoruM3SvgNormalizer', () => {
    it('injects width and height from viewBox when missing', () => {
        const input =
            '<svg viewBox="0 0 200 100"><rect width="200" height="100"/></svg>';
        const result = normalizeSvgString(input);

        expect(result).toContain('width="200"');
        expect(result).toContain('height="100"');
        expect(result).toContain('xmlns="http://www.w3.org/2000/svg"');
    });

    it('handles comma-separated and decimal viewBox values', () => {
        const input =
            '<svg viewBox="0, 0, 48.5, 96.25"><circle cx="24" cy="48" r="10"/></svg>';
        const result = normalizeSvgString(input);

        expect(result).toContain('width="48.5"');
        expect(result).toContain('height="96.25"');
    });

    it('preserves existing width, height, and xmlns', () => {
        const input =
            '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 100 100"></svg>';
        const result = normalizeSvgString(input);

        expect(result).toBe(input);
    });

    it('falls back to default 512 dimensions when viewBox is absent', () => {
        const input = '<svg><circle cx="50" cy="50" r="50"/></svg>';
        const result = normalizeSvgString(input);

        expect(result).toContain('width="512"');
        expect(result).toContain('height="512"');
        expect(result).toContain('xmlns="http://www.w3.org/2000/svg"');
    });

    it('returns original text if not an SVG', () => {
        const input = '<div>not an svg</div>';
        expect(normalizeSvgString(input)).toBe(input);
    });

    it('converts normalized SVG string to safe encoded data URL', () => {
        const svg = '<svg width="100" height="100"><text>Logo 🎵</text></svg>';
        const dataUrl = svgStringToDataUrl(svg);

        expect(dataUrl).toMatch(/^data:image\/svg\+xml;charset=utf-8,/);
        expect(decodeURIComponent(dataUrl.split(',')[1])).toBe(svg);
    });

    it('correctly normalizes self-closing SVG tags without corrupting syntax', () => {
        const input = '<svg viewBox="0 0 120 60" />';
        const result = normalizeSvgString(input);

        expect(result).toContain('width="120"');
        expect(result).toContain('height="60"');
        expect(result).toContain('xmlns="http://www.w3.org/2000/svg"');
        expect(result).toMatch(/\/>$/);
        expect(result).not.toContain('/ xmlns');
    });

    it('replaces percentage width and height with pixel dimensions from viewBox', () => {
        const input =
            '<svg width="100%" height="100%" viewBox="0 0 640 480"><rect /></svg>';
        const result = normalizeSvgString(input);

        expect(result).toContain('width="640"');
        expect(result).toContain('height="480"');
        expect(result).not.toContain('width="100%"');
        expect(result).not.toContain('height="100%"');
    });
});
