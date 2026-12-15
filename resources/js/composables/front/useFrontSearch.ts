import { computed, ref, watch } from 'vue';
import { stationToPlayerStation } from '@/composables/player/stationToPlayerStation';
import type { StationLike } from '@/composables/player/stationToPlayerStation';
import type { PlayerStation } from '@/composables/useXLocalPlayer';
import { getPublicStationUrl } from '@/lib/stationUrl';

export interface SearchStation extends StationLike {
    banner_url?: string | null;
    description?: string | null;
    followers_count?: number;
    fuzzyScore?: number;
    matchType?:
        'name' | 'frequency' | 'slug' | 'city' | 'genre' | 'country' | 'none';
}

export interface SearchCity {
    name: string;
    alias: string[];
    count: number;
    score?: number;
}

export interface SearchGenre {
    name: string;
    score?: number;
}

export type UnifiedSearchItem =
    | { type: 'city'; data: SearchCity }
    | { type: 'genre'; data: SearchGenre }
    | { type: 'station'; data: SearchStation };

const KNOWN_CITIES: SearchCity[] = [
    {
        name: 'Jakarta',
        alias: ['dki', 'jakarta pusat', 'jakarta selatan', 'jabodetabek'],
        count: 139,
    },
    {
        name: 'Jawa Timur',
        alias: ['surabaya', 'malang', 'jember', 'kediri', 'jatim'],
        count: 89,
    },
    {
        name: 'Jawa Barat',
        alias: ['bandung', 'bogor', 'bekasi', 'cirebon', 'jabar'],
        count: 62,
    },
    {
        name: 'Jawa Tengah',
        alias: ['semarang', 'solo', 'surakarta', 'magelang', 'jateng'],
        count: 25,
    },
    {
        name: 'Bali',
        alias: ['denpasar', 'kuta', 'badung', 'singaraja'],
        count: 22,
    },
    {
        name: 'Sumatera Utara',
        alias: ['medan', 'binjai', 'pematangsiantar', 'sumut'],
        count: 16,
    },
    {
        name: 'D.I. Yogyakarta',
        alias: ['jogja', 'yogyakarta', 'sleman', 'bantul', 'diy'],
        count: 16,
    },
    {
        name: 'Sulawesi Selatan',
        alias: ['makassar', 'gowa', 'sulsel'],
        count: 14,
    },
    {
        name: 'Sumatera Barat',
        alias: ['padang', 'bukittinggi', 'sumbar'],
        count: 14,
    },
    { name: 'Sumatera Selatan', alias: ['palembang', 'sumsel'], count: 12 },
    { name: 'Aceh', alias: ['banda aceh', 'lhokseumawe'], count: 11 },
    {
        name: 'Kepulauan Riau',
        alias: ['batam', 'tanjungpinang', 'kepri'],
        count: 10,
    },
    { name: 'Banten', alias: ['serang', 'tangerang', 'cilegon'], count: 9 },
    {
        name: 'Kalimantan Selatan',
        alias: ['banjarmasin', 'banjarbaru', 'kalsel'],
        count: 6,
    },
    { name: 'Papua Tengah', alias: ['nabire', 'timika', 'papua'], count: 5 },
    { name: 'Kalimantan Tengah', alias: ['palangkaraya', 'kalteng'], count: 5 },
    { name: 'Jambi', alias: ['jambi'], count: 5 },
    {
        name: 'Kalimantan Barat',
        alias: ['pontianak', 'singkawang', 'kalbar'],
        count: 4,
    },
    { name: 'Bangka Belitung', alias: ['pangkalpinang', 'babel'], count: 4 },
    { name: 'Bengkulu', alias: ['bengkulu'], count: 4 },
    { name: 'Lampung', alias: ['bandar lampung'], count: 3 },
    {
        name: 'Nusa Tenggara Barat',
        alias: ['mataram', 'lombok', 'ntb'],
        count: 3,
    },
    { name: 'Maluku', alias: ['ambon'], count: 2 },
    {
        name: 'Kalimantan Timur',
        alias: ['samarinda', 'balikpapan', 'kaltim'],
        count: 2,
    },
    { name: 'Nusa Tenggara Timur', alias: ['kupang', 'ntt'], count: 1 },
];

const KNOWN_GENRES: SearchGenre[] = [
    { name: 'Pop Indonesia' },
    { name: 'News/Talk' },
    { name: 'Dangdut' },
    { name: 'Rock' },
    { name: 'Jazz' },
    { name: 'Religious' },
    { name: 'Public Radio' },
    { name: 'Educational' },
    { name: 'Variety' },
];

const isOpen = ref(false);
const query = ref('');
const activeGenre = ref<string>('all');
const results = ref<SearchStation[]>([]);
const isLoading = ref(false);
const selectedIndex = ref(0);
const topGenres = ref<{ id: string; label: string; count?: number }[]>([
    { id: 'all', label: 'all' },
    { id: 'General Entertainment', label: 'General Entertainment' },
    { id: 'Public & Government', label: 'Public & Government' },
    { id: 'Pop & Hits', label: 'Pop & Hits' },
]);

// In-memory query cache, bounded so a long-lived session cannot grow it unboundedly.
const MAX_CACHE_ENTRIES = 50;
const searchCache = new Map<string, SearchStation[]>();
let abortController: AbortController | null = null;
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

function cacheSearchResults(key: string, value: SearchStation[]): void {
    if (searchCache.has(key)) {
        // Refresh recency so the entry survives an LRU-style eviction.
        searchCache.delete(key);
    }

    searchCache.set(key, value);

    if (searchCache.size > MAX_CACHE_ENTRIES) {
        const oldestKey = searchCache.keys().next().value;

        if (oldestKey !== undefined) {
            searchCache.delete(oldestKey);
        }
    }
}

export function fuzzyMatch(
    pattern: string,
    text: string,
): { matches: boolean; score: number } {
    if (!pattern) {
        return { matches: true, score: 0 };
    }

    if (!text) {
        return { matches: false, score: -1 };
    }

    const p = pattern.toLowerCase().trim();
    const t = text.toLowerCase();

    // 1. Exact start match (Highest priority)
    if (t.startsWith(p)) {
        return { matches: true, score: 1000 - (t.length - p.length) };
    }

    // 2. Exact word / substring match
    const subIdx = t.indexOf(p);

    if (subIdx !== -1) {
        return { matches: true, score: 500 - subIdx };
    }

    // 3. Compact alphanumeric normalization match (e.g. "usmjaya" vs "USM Jaya", "1014" vs "101.4 FM")
    const compactP = p.replace(/[^a-z0-9]/g, '');
    const compactT = t.replace(/[^a-z0-9]/g, '');

    if (compactP.length > 0) {
        if (compactT.startsWith(compactP)) {
            return {
                matches: true,
                score: 800 - (compactT.length - compactP.length),
            };
        }

        const compactSubIdx = compactT.indexOf(compactP);

        if (compactSubIdx !== -1) {
            return { matches: true, score: 450 - compactSubIdx };
        }
    }

    // 4. Subsequence fuzzy match
    let pIdx = 0;
    let score = 0;
    let prevMatchedIdx = -2;

    for (let i = 0; i < t.length && pIdx < p.length; i++) {
        if (t[i] === p[pIdx]) {
            if (i === prevMatchedIdx + 1) {
                score += 10;
            } else {
                score += 2;
            }

            prevMatchedIdx = i;
            pIdx++;
        }
    }

    if (pIdx === p.length) {
        return { matches: true, score };
    }

    return { matches: false, score: -1 };
}

export function rankStations(
    stations: SearchStation[],
    q: string,
): SearchStation[] {
    if (!q.trim()) {
        return stations;
    }

    const scored = stations
        .map((s) => {
            const nameMatch = fuzzyMatch(q, s.name);
            const frequencyMatch = fuzzyMatch(q, s.frequency || '');
            const slugMatch = fuzzyMatch(q, s.slug || '');
            const cityMatch = fuzzyMatch(q, s.city || '');
            const genreMatch = fuzzyMatch(q, s.genre || '');
            const countryMatch = fuzzyMatch(q, s.country || '');

            let maxScore = -1;
            let matchType: NonNullable<SearchStation['matchType']> = 'none';

            if (nameMatch.matches) {
                maxScore = nameMatch.score + 50;
                matchType = 'name';
            }

            if (
                frequencyMatch.matches &&
                frequencyMatch.score + 40 > maxScore
            ) {
                maxScore = frequencyMatch.score + 40;
                matchType = 'frequency';
            }

            if (slugMatch.matches && slugMatch.score + 35 > maxScore) {
                maxScore = slugMatch.score + 35;
                matchType = 'slug';
            }

            if (cityMatch.matches && cityMatch.score + 30 > maxScore) {
                maxScore = cityMatch.score + 30;
                matchType = 'city';
            }

            if (genreMatch.matches && genreMatch.score + 20 > maxScore) {
                maxScore = genreMatch.score + 20;
                matchType = 'genre';
            }

            if (countryMatch.matches && countryMatch.score > maxScore) {
                maxScore = countryMatch.score;
                matchType = 'country';
            }

            // Preserve server-returned stations (e.g. typo, alias, tag, or
            // description matches) with a baseline score in server order.
            if (maxScore < 0) {
                maxScore = 1;
                matchType = 'none';
            }

            return {
                ...s,
                fuzzyScore: maxScore,
                matchType,
            };
        })
        .sort((a, b) => (b.fuzzyScore ?? 0) - (a.fuzzyScore ?? 0));

    return scored;
}

export function useFrontSearch() {
    function openSearch(initialQuery = ''): void {
        isOpen.value = true;

        if (initialQuery) {
            query.value = initialQuery;
        }

        selectedIndex.value = 0;
        fetchResults(query.value, activeGenre.value);
    }

    function closeSearch(): void {
        isOpen.value = false;
        query.value = '';
        selectedIndex.value = 0;
    }

    function toggleSearch(): void {
        if (isOpen.value) {
            closeSearch();
        } else {
            openSearch();
        }
    }

    async function fetchResults(q: string, genre: string): Promise<void> {
        const cacheKey = `${genre}:${q.trim().toLowerCase()}`;

        // Cancel any in-flight request first, so its late response cannot
        // overwrite the results for a newer (possibly cached) query.
        abortController?.abort();
        abortController = null;

        if (searchCache.has(cacheKey)) {
            const cached = searchCache.get(cacheKey)!;
            results.value = rankStations(cached, q);
            isLoading.value = false;

            return;
        }

        const controller = new AbortController();
        abortController = controller;

        isLoading.value = true;

        try {
            const params = new URLSearchParams();

            if (q.trim()) {
                params.append('q', q.trim());
            }

            if (genre && genre !== 'all') {
                params.append('genre', genre);
            }

            params.append('limit', '30');

            const res = await fetch(`/radio/search?${params.toString()}`, {
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                },
            });

            if (res.ok) {
                const data = await res.json();
                const fetched = (data.stations || []) as SearchStation[];

                if (
                    Array.isArray(data.top_genres) &&
                    data.top_genres.length > 0
                ) {
                    topGenres.value = [
                        { id: 'all', label: 'all' },
                        ...data.top_genres,
                    ];
                }

                cacheSearchResults(cacheKey, fetched);
                results.value = rankStations(fetched, q);
            }
        } catch (e: any) {
            if (e.name !== 'AbortError') {
                console.error('Search fetch error:', e);
            }
        } finally {
            if (abortController === controller) {
                abortController = null;
                isLoading.value = false;
            }
        }
    }

    function onQueryInput(newQuery: string): void {
        query.value = newQuery;
        selectedIndex.value = 0;

        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }

        debounceTimer = setTimeout(() => {
            fetchResults(query.value, activeGenre.value);
        }, 150);
    }

    function setGenre(genre: string): void {
        activeGenre.value = genre;
        selectedIndex.value = 0;
        fetchResults(query.value, activeGenre.value);
    }

    const matchingCities = computed((): SearchCity[] => {
        const q = query.value.trim().toLowerCase();

        if (!q) {
            return [];
        }

        return KNOWN_CITIES.map((c) => {
            const nameMatch = fuzzyMatch(q, c.name);
            let bestScore = nameMatch.matches ? nameMatch.score : -1;

            for (const alias of c.alias) {
                const aliasMatch = fuzzyMatch(q, alias);

                if (aliasMatch.matches && aliasMatch.score > bestScore) {
                    bestScore = aliasMatch.score;
                }
            }

            return {
                ...c,
                score: bestScore,
            };
        })
            .filter((c) => (c.score ?? -1) >= 0)
            .sort((a, b) => (b.score ?? 0) - (a.score ?? 0))
            .slice(0, 3);
    });

    const matchingGenres = computed((): SearchGenre[] => {
        const q = query.value.trim().toLowerCase();

        if (!q) {
            return [];
        }

        return KNOWN_GENRES.map((g) => {
            const m = fuzzyMatch(q, g.name);

            return {
                ...g,
                score: m.matches ? m.score : -1,
            };
        })
            .filter((g) => (g.score ?? -1) >= 0)
            .sort((a, b) => (b.score ?? 0) - (a.score ?? 0))
            .slice(0, 2);
    });

    const unifiedItems = computed((): UnifiedSearchItem[] => {
        const list: UnifiedSearchItem[] = [];

        for (const city of matchingCities.value) {
            list.push({ type: 'city', data: city });
        }

        for (const genre of matchingGenres.value) {
            list.push({ type: 'genre', data: genre });
        }

        for (const station of results.value) {
            list.push({ type: 'station', data: station });
        }

        return list;
    });

    function selectNext(): void {
        const total = unifiedItems.value.length;

        if (total === 0) {
            return;
        }

        selectedIndex.value = (selectedIndex.value + 1) % total;
    }

    function selectPrev(): void {
        const total = unifiedItems.value.length;

        if (total === 0) {
            return;
        }

        selectedIndex.value = (selectedIndex.value - 1 + total) % total;
    }

    const activeItem = computed(() => {
        if (unifiedItems.value.length === 0) {
            return null;
        }

        return unifiedItems.value[selectedIndex.value] || null;
    });

    function toPlayerStation(station: SearchStation): PlayerStation {
        return stationToPlayerStation(station);
    }

    function getStationUrl(station: SearchStation): string {
        return getPublicStationUrl(station);
    }

    // When the result set shrinks (new query, genre change) the highlighted
    // row can land out of range — clamp it back so keyboard Enter always acts
    // on a real item instead of silently no-op'ing.
    watch(unifiedItems, (items) => {
        if (items.length === 0) {
            selectedIndex.value = 0;
        } else if (selectedIndex.value >= items.length) {
            selectedIndex.value = items.length - 1;
        }
    });

    return {
        isOpen,
        query,
        activeGenre,
        topGenres,
        results,
        isLoading,
        selectedIndex,
        matchingCities,
        matchingGenres,
        unifiedItems,
        activeItem,
        openSearch,
        closeSearch,
        toggleSearch,
        onQueryInput,
        setGenre,
        selectNext,
        selectPrev,
        toPlayerStation,
        getStationUrl,
    };
}
