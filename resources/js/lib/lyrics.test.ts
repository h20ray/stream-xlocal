import { describe, expect, it } from 'vitest';
import { cleanPlainLyrics, parseLyricMetadata, parseLyrics } from './lyrics';

describe('parseLyrics', () => {
    it('parses mm:ss(.mmm) timestamps', () => {
        const result = parseLyrics(
            "[00:19.476] I'll feel the fear for you\n[00:22.314] I'll cry your tears for you",
        );

        expect(result).not.toBeNull();
        expect(result![0]).toEqual({
            time: 19.476,
            text: "I'll feel the fear for you",
        });
        expect(result![1]).toEqual({
            time: 22.314,
            text: "I'll cry your tears for you",
        });
    });

    it('parses hh:mm:ss(.mmm) timestamps', () => {
        const result = parseLyrics(
            "[00:00:13.185] Hari ini kut'rima kabarmu\n[00:00:19.568] Kau tanya apakah 'ku baik saja",
        );

        expect(result).not.toBeNull();
        expect(result![0]).toEqual({
            time: 13.185,
            text: "Hari ini kut'rima kabarmu",
        });
        expect(result![1]).toEqual({
            time: 19.568,
            text: "Kau tanya apakah 'ku baik saja",
        });
    });

    it('returns null for plain text without timestamps', () => {
        expect(
            parseLyrics(
                "I'll feel the fear for you\nI'll cry your tears for you",
            ),
        ).toBeNull();
    });

    it('returns null for metadata tags only', () => {
        expect(
            parseLyrics(
                '[ti: Rindu Kamu]\n[ar: Duo Maia]\n[al: Rindu Kamu - Single]',
            ),
        ).toBeNull();
    });

    it('returns null when all timestamps are identical', () => {
        expect(
            parseLyrics(
                '[00:0] dummy one\n[00:0] dummy two\n[00:0] dummy three',
            ),
        ).toBeNull();
    });

    it('ignores metadata tags in output but keeps synced lines', () => {
        const result = parseLyrics(
            "[ti: Rindu Kamu]\n[ar: Duo Maia]\n[00:00:13.185] Hari ini kut'rima kabarmu",
        );

        expect(result).not.toBeNull();
        expect(result).toHaveLength(1);
        expect(result![0].text).toBe("Hari ini kut'rima kabarmu");
    });

    it('strips timestamps from line text', () => {
        const result = parseLyrics(
            "[00:10.00] Don't worry about me\n[00:11.00] Don't worry about me",
        );

        expect(result![0].text).toBe("Don't worry about me");
    });

    it('returns null for empty input', () => {
        expect(parseLyrics('')).toBeNull();
    });
});

describe('parseLyricMetadata', () => {
    it('extracts ti/ar/al tags', () => {
        const metadata = parseLyricMetadata(
            '[ti: Rindu Kamu]\n[ar: Duo Maia]\n[al: Rindu Kamu - Single]',
        );

        expect(metadata).toEqual({
            title: 'Rindu Kamu',
            artist: 'Duo Maia',
            album: 'Rindu Kamu - Single',
        });
    });

    it('handles spaces after the colon', () => {
        const metadata = parseLyricMetadata(
            "[ti: Don't Worry About Me]\n[ar: Frances]",
        );

        expect(metadata.title).toBe("Don't Worry About Me");
        expect(metadata.artist).toBe('Frances');
    });

    it('returns empty object when no tags', () => {
        expect(parseLyricMetadata('plain text only')).toEqual({});
    });
});

describe('cleanPlainLyrics', () => {
    it('strips timestamps and metadata tags', () => {
        const result = cleanPlainLyrics(
            "[ti: Rindu Kamu]\n[00:00:13.185] Hari ini kut'rima kabarmu\n[00:00:19.568] Kau tanya apakah 'ku baik saja",
        );

        expect(result).toBe(
            "Hari ini kut'rima kabarmu\nKau tanya apakah 'ku baik saja",
        );
    });

    it('returns empty for empty input', () => {
        expect(cleanPlainLyrics('')).toBe('');
    });
});
