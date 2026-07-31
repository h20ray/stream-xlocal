export interface OptionItem {
    code: string;
    name: string;
}

export const COUNTRIES: OptionItem[] = [
    { code: 'Indonesia', name: 'Indonesia' },
    { code: 'International', name: 'International / Other' },
];

export const INDONESIA_TOP_CITIES: string[] = [
    // Java (Major & Metropolitan)
    'Jakarta',
    'Surabaya',
    'Bandung',
    'Semarang',
    'Yogyakarta',
    'Surakarta (Solo)',
    'Malang',
    'Bekasi',
    'Depok',
    'Tangerang',
    'Tangerang Selatan',
    'Bogor',
    'Cirebon',
    'Tegal',
    'Pekalongan',
    'Purwokerto',
    'Kediri',
    'Madiun',
    'Probolinggo',
    'Pasuruan',
    'Banyuwangi',
    'Tasikmalaya',
    'Sukabumi',
    'Serang',
    'Cilegon',
    'Magelang',
    'Salatiga',
    'Mojokerto',
    'Blitar',
    'Batu',
    // Sumatra
    'Medan',
    'Palembang',
    'Batam',
    'Pekanbaru',
    'Bandar Lampung',
    'Padang',
    // Kalimantan
    'Samarinda',
    'Balikpapan',
    'Banjarmasin',
    'Pontianak',
    // Sulawesi & Eastern Indonesia
    'Makassar',
    'Manado',
    'Denpasar (Bali)',
    'Mataram',
    'Jayapura',
    'Ambon',
];

export const LANGUAGES: OptionItem[] = [
    { code: 'Bahasa Indonesia', name: 'Bahasa Indonesia' },
    { code: 'Foreign', name: 'Foreign / English' },
];

/**
 * Smart Tag System: Auto-generates high-relevance tag keywords based on station slug, name, genre, and city.
 */
export function generateSmartTags(params: {
    slug?: string;
    name?: string;
    genre?: string;
    city?: string;
    country?: string;
}): string[] {
    const rawTokens: string[] = [];

    if (params.slug) {
        params.slug
            .toLowerCase()
            .split(/[-_\s]+/)
            .forEach((t) => rawTokens.push(t));
    }

    if (params.name) {
        params.name
            .toLowerCase()
            .split(/[-_\s]+/)
            .forEach((t) => rawTokens.push(t));
    }

    if (params.genre) {
        rawTokens.push(params.genre.toLowerCase());
    }

    if (params.city) {
        params.city
            .toLowerCase()
            .replace(/\(.*\)/, '')
            .trim()
            .split(/[-_\s]+/)
            .forEach((t) => rawTokens.push(t));
    }

    const stopWords = new Set([
        'radio',
        'fm',
        'am',
        'station',
        'stasiun',
        'live',
        'stream',
        'official',
        'the',
        'and',
        'of',
        'in',
        'on',
    ]);

    const tagSet = new Set<string>();

    for (const token of rawTokens) {
        const clean = token.replace(/[^a-z0-9]/g, '').trim();

        if (clean.length > 1 && !stopWords.has(clean)) {
            tagSet.add(clean);
        }
    }

    if (params.genre) {
        tagSet.add(params.genre.toLowerCase());
    }

    return Array.from(tagSet);
}
