import { describe, expect, it } from 'vitest';
import { fuzzyMatch, rankStations, useFrontSearch } from '../useFrontSearch';
import type { SearchStation } from '../useFrontSearch';

describe('useFrontSearch Fuzzy Matching & Ranking', () => {
    it('matches exact start prefix with high score', () => {
        const result = fuzzyMatch('pram', 'PRAMBORS');
        expect(result.matches).toBe(true);
        expect(result.score).toBeGreaterThan(900);
    });

    it('matches substring with good score', () => {
        const result = fuzzyMatch('swara', 'iSWARA 101.4 FM Jakarta');
        expect(result.matches).toBe(true);
        expect(result.score).toBeGreaterThan(400);
    });

    it('matches fuzzy subsequence characters', () => {
        const result = fuzzyMatch('pmbrs', 'PRAMBORS');
        expect(result.matches).toBe(true);
        expect(result.score).toBeGreaterThan(0);
    });

    it('ranks exact name match higher than fuzzy matches', () => {
        const stations: SearchStation[] = [
            {
                id: 1,
                name: 'Suara Surabaya',
                slug: 'suara-surabaya',
                country: 'Indonesia',
                city: 'Surabaya',
                genre: 'News/Talk',
                stream_url: 'https://example.com/stream',
                logo_url: null,
                cover_url: null,
                banner_url: null,
                description: null,
                primary_color: null,
                secondary_color: null,
                api_base_url: null,
                station_identifier: null,
            },
            {
                id: 2,
                name: 'iSWARA 101.4 FM Jakarta',
                slug: 'iswara-jakarta',
                country: 'Indonesia',
                city: 'Jakarta',
                genre: 'Pop Indonesia',
                stream_url: 'https://example.com/stream2',
                logo_url: null,
                cover_url: null,
                banner_url: null,
                description: null,
                primary_color: null,
                secondary_color: null,
                api_base_url: null,
                station_identifier: null,
            },
        ];

        const ranked = rankStations(stations, 'iswara');
        expect(ranked.length).toBe(2);
        expect(ranked[0].id).toBe(2);
        expect(ranked[1].id).toBe(1);
        expect(ranked[1].fuzzyScore).toBe(1);
        expect(ranked[1].matchType).toBe('none');
    });

    it('matches compact alphanumeric queries against spaced or punctuated text', () => {
        const usmResult = fuzzyMatch('usmjaya', 'USM Jaya');
        expect(usmResult.matches).toBe(true);
        expect(usmResult.score).toBeGreaterThanOrEqual(800);

        const freqResult = fuzzyMatch('1014', '101.4 FM');
        expect(freqResult.matches).toBe(true);
        expect(freqResult.score).toBeGreaterThan(700);
    });

    it('scores frequency and slug and preserves server-returned typo/alias stations', () => {
        const makeStation = (
            overrides: Partial<SearchStation> & {
                id: number;
                name: string;
                slug: string;
            },
        ): SearchStation => ({
            country: 'Indonesia',
            city: 'Jakarta',
            genre: 'Pop Indonesia',
            stream_url: 'https://example.com/stream',
            logo_url: null,
            cover_url: null,
            banner_url: null,
            description: null,
            primary_color: null,
            secondary_color: null,
            api_base_url: null,
            station_identifier: null,
            ...overrides,
        });

        const byFrequency = rankStations(
            [
                makeStation({
                    id: 10,
                    name: 'iSWARA Jakarta',
                    slug: 'iswara-jakarta',
                    frequency: '101.4 FM',
                }),
            ],
            '1014',
        );
        expect(byFrequency).toHaveLength(1);
        expect(byFrequency[0].matchType).toBe('frequency');
        expect(byFrequency[0].fuzzyScore).toBeGreaterThan(700);

        const bySlug = rankStations(
            [
                makeStation({
                    id: 11,
                    name: 'USM Radio',
                    slug: 'usm-jaya-fm',
                }),
            ],
            'usmjayafm',
        );
        expect(bySlug).toHaveLength(1);
        expect(bySlug[0].matchType).toBe('slug');
        expect(bySlug[0].fuzzyScore).toBeGreaterThan(700);

        const serverStations: SearchStation[] = [
            makeStation({
                id: 20,
                name: 'Prambors FM',
                slug: 'prambors-fm',
            }),
            makeStation({
                id: 21,
                name: 'Geronimo FM',
                slug: 'geronimo-fm',
                city: 'D.I. Yogyakarta',
            }),
        ];

        const typoRanked = rankStations(serverStations, 'prambros');
        expect(typoRanked.map((s) => s.id)).toEqual([20, 21]);
        expect(typoRanked[0].fuzzyScore).toBe(1);
        expect(typoRanked[0].matchType).toBe('none');
        expect(typoRanked[1].fuzzyScore).toBe(1);
        expect(typoRanked[1].matchType).toBe('none');

        const aliasRanked = rankStations([serverStations[1]], 'jogja');
        expect(aliasRanked).toHaveLength(1);
        expect(aliasRanked[0].id).toBe(21);
        expect(aliasRanked[0].fuzzyScore).toBe(1);
        expect(aliasRanked[0].matchType).toBe('none');
    });

    it('matches by city or genre when searching', () => {
        const stations: SearchStation[] = [
            {
                id: 1,
                name: 'Geronimo FM',
                slug: 'geronimo-fm',
                country: 'Indonesia',
                city: 'Yogyakarta',
                genre: 'Educational',
                stream_url: 'https://example.com/stream',
                logo_url: null,
                cover_url: null,
                banner_url: null,
                description: null,
                primary_color: null,
                secondary_color: null,
                api_base_url: null,
                station_identifier: null,
            },
        ];

        const matchByGenre = rankStations(stations, 'educational');
        expect(matchByGenre.length).toBe(1);
        expect(matchByGenre[0].name).toBe('Geronimo FM');
    });

    it('matches city names and aliases in useFrontSearch composable', () => {
        const { onQueryInput, matchingCities, matchingGenres } =
            useFrontSearch();

        onQueryInput('jak');
        expect(matchingCities.value.length).toBeGreaterThan(0);
        expect(matchingCities.value[0].name).toBe('Jakarta');

        onQueryInput('dangdut');
        expect(matchingGenres.value.length).toBeGreaterThan(0);
        expect(matchingGenres.value[0].name).toBe('Dangdut');
    });
});
