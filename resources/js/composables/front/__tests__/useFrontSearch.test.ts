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
        expect(ranked.length).toBe(1);
        expect(ranked[0].id).toBe(2);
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
