import { describe, expect, it } from 'vitest';
import {
    cleanBroadcastJunk,
    sanitizeTrackMetadata,
    stripMetadataNoise,
} from '../metadataSanitizer';

describe('metadataSanitizer', () => {
    describe('cleanBroadcastJunk', () => {
        it('strips "Now Playing:" prefix without space before colon', () => {
            expect(
                cleanBroadcastJunk('Now Playing: Bruno Mars - 24K Magic'),
            ).toBe('Bruno Mars - 24K Magic');
        });

        it('strips "Now Playing :" prefix with space before colon', () => {
            expect(
                cleanBroadcastJunk('Now Playing : Bruno Mars - 24K Magic'),
            ).toBe('Bruno Mars - 24K Magic');
        });

        it('strips "Now On Air:" prefix', () => {
            expect(cleanBroadcastJunk('Now On Air: Tulus')).toBe('Tulus');
        });

        it('strips "Now On Air :" prefix with space before colon', () => {
            expect(cleanBroadcastJunk('Now On Air : Tulus')).toBe('Tulus');
        });

        it('strips "NOW ON AIR  :  " in all-caps with multiple spaces', () => {
            expect(cleanBroadcastJunk('NOW ON AIR  :  Coldplay - Yellow')).toBe(
                'Coldplay - Yellow',
            );
        });

        it('strips "Currently Playing - " prefix with hyphen', () => {
            expect(
                cleanBroadcastJunk('Currently Playing - Adele - Easy On Me'),
            ).toBe('Adele - Easy On Me');
        });

        it('strips Indonesian radio prefix "Sedang Diputar : "', () => {
            expect(
                cleanBroadcastJunk('Sedang Diputar : Raisa - Kali Kedua'),
            ).toBe('Raisa - Kali Kedua');
        });

        it('strips "NP: " shorthand prefix', () => {
            expect(cleanBroadcastJunk('NP: The Weeknd - Starboy')).toBe(
                'The Weeknd - Starboy',
            );
        });

        it('strips station prefixed tag like "[Prambors] - Now Playing: "', () => {
            expect(
                cleanBroadcastJunk(
                    '[Prambors] - Now Playing: Justin Bieber - Peaches',
                ),
            ).toBe('Justin Bieber - Peaches');
        });

        it('strips trailing stream promo text like " - Listen live on Prambors"', () => {
            expect(
                cleanBroadcastJunk(
                    'Taylor Swift - Cruel Summer - Listen live on Prambors FM',
                ),
            ).toBe('Taylor Swift - Cruel Summer');
        });
    });

    describe('stripMetadataNoise', () => {
        it('strips both broadcast junk and official video tags', () => {
            expect(
                stripMetadataNoise(
                    'Now Playing : Bruno Mars - 24K Magic (Official Music Video) [HD]',
                ),
            ).toBe('Bruno Mars - 24K Magic');
        });
    });

    describe('sanitizeTrackMetadata', () => {
        it('splits bundled "Artist - Title" and strips prefixes cleanly', () => {
            const result = sanitizeTrackMetadata(
                'Now Playing : Bruno Mars - 24K Magic',
                '',
            );
            expect(result.artist).toBe('Bruno Mars');
            expect(result.title).toBe('24K Magic');
        });

        it('strips redundant artist from title', () => {
            const result = sanitizeTrackMetadata(
                'Slchld - Love is a mystery',
                'Slchld',
            );
            expect(result.artist).toBe('Slchld');
            expect(result.title).toBe('Love is a mystery');
        });

        it('normalizes [+] and + artist separators', () => {
            const result = sanitizeTrackMetadata(
                'Biar Menjadi Kenangan',
                'Now On Air : Raisa [+] Ahmad Dhani',
            );
            expect(result.artist).toBe('Raisa & Ahmad Dhani');
            expect(result.title).toBe('Biar Menjadi Kenangan');
        });
    });

    describe('PHP/JS parity (TrackSanitizer)', () => {
        // These fixtures mirror tests/Unit/Radio/TrackSanitizerTest.php. The PHP
        // and JS patterns are duplicated by design; this guards against drift.
        // If you change a pattern on one side, update both AND this fixture.
        const fixtures: Array<{
            title: string;
            artist: string;
            expectedTitle: string;
            expectedArtist: string;
        }> = [
            {
                title: 'Now Playing: Bruno Mars - 24K Magic',
                artist: '',
                expectedTitle: '24K Magic',
                expectedArtist: 'Bruno Mars',
            },
            {
                title: 'Now Playing : Bruno Mars - 24K Magic',
                artist: '',
                expectedTitle: '24K Magic',
                expectedArtist: 'Bruno Mars',
            },
            {
                title: 'Monokrom',
                artist: 'Now On Air: Tulus',
                expectedTitle: 'Monokrom',
                expectedArtist: 'Tulus',
            },
            {
                title: 'Monokrom',
                artist: 'Now On Air : Tulus',
                expectedTitle: 'Monokrom',
                expectedArtist: 'Tulus',
            },
            {
                title: 'NOW ON AIR  :  Coldplay - Yellow',
                artist: '',
                expectedTitle: 'Yellow',
                expectedArtist: 'Coldplay',
            },
            {
                title: 'Currently Playing - Adele - Easy On Me',
                artist: '',
                expectedTitle: 'Easy On Me',
                expectedArtist: 'Adele',
            },
            {
                title: 'Sedang Diputar : Raisa - Kali Kedua',
                artist: '',
                expectedTitle: 'Kali Kedua',
                expectedArtist: 'Raisa',
            },
            {
                title: 'NP: The Weeknd - Starboy',
                artist: '',
                expectedTitle: 'Starboy',
                expectedArtist: 'The Weeknd',
            },
            {
                title: '[Prambors FM] - Now Playing : Justin Bieber - Peaches',
                artist: '',
                expectedTitle: 'Peaches',
                expectedArtist: 'Justin Bieber',
            },
            {
                title: 'Taylor Swift - Cruel Summer - Listen live on Prambors FM',
                artist: '',
                expectedTitle: 'Cruel Summer',
                expectedArtist: 'Taylor Swift',
            },
            {
                title: "All Too Well (Taylor's Version) (Alb.red Taylor's Version '2021)",
                artist: 'Taylor Swift',
                expectedTitle: "All Too Well (Taylor's Version)",
                expectedArtist: 'Taylor Swift',
            },
            {
                title: 'Cruel Summer [Alb. Lover]',
                artist: 'Taylor Swift',
                expectedTitle: 'Cruel Summer',
                expectedArtist: 'Taylor Swift',
            },
            {
                title: 'Takkan Berpaling Dari-Mu (Ost. Para Pencari Tuhan)',
                artist: 'Rossa',
                expectedTitle: 'Takkan Berpaling Dari-Mu',
                expectedArtist: 'Rossa',
            },
            {
                title: 'Tak Ingin Usai (Single 2022)',
                artist: 'Keisya Levronka',
                expectedTitle: 'Tak Ingin Usai',
                expectedArtist: 'Keisya Levronka',
            },
            {
                title: 'Hati-Hati di Jalan (Album Version)',
                artist: 'Tulus',
                expectedTitle: 'Hati-Hati di Jalan',
                expectedArtist: 'Tulus',
            },
            {
                title: 'In the End (2020 Remaster)',
                artist: 'Linkin Park',
                expectedTitle: 'In the End',
                expectedArtist: 'Linkin Park',
            },
            {
                title: 'Matahariku (Rec. 2021)',
                artist: 'Penyanyi',
                expectedTitle: 'Matahariku',
                expectedArtist: 'Penyanyi',
            },
            {
                title: 'Bintang (Rel. 2019)',
                artist: 'Penyanyi',
                expectedTitle: 'Bintang',
                expectedArtist: 'Penyanyi',
            },
            // Negative fixtures: tag prefixes must not eat legitimate words.
            {
                title: 'Lagu (Recording Sessions 2021)',
                artist: 'Penyanyi',
                expectedTitle: 'Lagu (Recording Sessions 2021)',
                expectedArtist: 'Penyanyi',
            },
            {
                title: 'Dreams (Relaxing Piano)',
                artist: 'Komposer',
                expectedTitle: 'Dreams (Relaxing Piano)',
                expectedArtist: 'Komposer',
            },
            {
                title: 'Hujan (Albatross)',
                artist: 'Penyanyi',
                expectedTitle: 'Hujan (Albatross)',
                expectedArtist: 'Penyanyi',
            },
            {
                title: 'Burung (Ostrich Tales)',
                artist: 'Penyanyi',
                expectedTitle: 'Burung (Ostrich Tales)',
                expectedArtist: 'Penyanyi',
            },
        ];

        it.each(fixtures)(
            'sanitizes "$title" + "$artist" to "$expectedTitle" / "$expectedArtist"',
            ({ title, artist, expectedTitle, expectedArtist }) => {
                const result = sanitizeTrackMetadata(title, artist);
                expect(result.title).toBe(expectedTitle);
                expect(result.artist).toBe(expectedArtist);
            },
        );
    });
});
