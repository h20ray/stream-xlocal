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
 * Smart Tag System: Auto-generates high-relevance tag keywords based on station slug, name, genre, city, and description.
 */
export function generateSmartTags(params: {
    slug?: string;
    name?: string;
    genre?: string;
    city?: string;
    country?: string;
    description?: string;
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
        // Radio common terms
        'radio',
        'fm',
        'am',
        'station',
        'stasiun',
        'live',
        'stream',
        'official',
        'online',
        'channel',
        'broadcasting',
        'broadcast',
        // English stop words
        'the',
        'and',
        'of',
        'in',
        'on',
        'at',
        'to',
        'for',
        'with',
        'by',
        'about',
        'as',
        'into',
        'like',
        'through',
        'after',
        'over',
        'between',
        'out',
        'against',
        'during',
        'without',
        'before',
        'under',
        'around',
        'among',
        'is',
        'are',
        'was',
        'were',
        'be',
        'been',
        'being',
        'have',
        'has',
        'had',
        'do',
        'does',
        'did',
        'but',
        'or',
        'so',
        'if',
        'then',
        'else',
        'when',
        'where',
        'why',
        'how',
        'all',
        'any',
        'both',
        'each',
        'few',
        'more',
        'most',
        'other',
        'some',
        'such',
        'no',
        'nor',
        'not',
        'only',
        'own',
        'same',
        'than',
        'too',
        'very',
        'can',
        'will',
        'just',
        'should',
        'now',
        'this',
        'that',
        'these',
        'those',
        'from',
        'your',
        'our',
        'their',
        'its',
        // Indonesian stop words
        'dan',
        'di',
        'ke',
        'dari',
        'yang',
        'ini',
        'itu',
        'adalah',
        'dengan',
        'untuk',
        'pada',
        'oleh',
        'sebagai',
        'akan',
        'atau',
        'dalam',
        'secara',
        'dapat',
        'kami',
        'anda',
        'kita',
        'bisa',
        'ada',
        'juga',
        'saat',
        'sudah',
        'telah',
        'serta',
        'hingga',
        'agar',
        'karena',
        'tentang',
        'setiap',
        'yaitu',
        'menjadi',
        'tersebut',
        'banyak',
        'sangat',
        'sebuah',
        'merupakan',
        'selalu',
        'memberikan',
        'menyajikan',
        'terbaik',
    ]);

    const tagSet = new Set<string>();

    for (const token of rawTokens) {
        const clean = token.replace(/[^a-z0-9]/g, '').trim();

        if (clean.length > 2 && !stopWords.has(clean) && !/^\d+$/.test(clean)) {
            tagSet.add(clean);
        }
    }

    // Extract smart keywords from description
    if (params.description && params.description.trim()) {
        const cleanDesc = params.description
            .toLowerCase()
            .replace(/<[^>]*>?/gm, '');

        const descWords = cleanDesc.match(/[a-z0-9]+/g) || [];
        const wordFreq = new Map<string, number>();

        for (const w of descWords) {
            if (w.length > 2 && !stopWords.has(w) && !/^\d+$/.test(w)) {
                wordFreq.set(w, (wordFreq.get(w) || 0) + 1);
            }
        }

        // Sort by frequency descending, then length descending
        const sortedDescKeywords = Array.from(wordFreq.entries())
            .sort((a, b) => b[1] - a[1] || b[0].length - a[0].length)
            .slice(0, 8)
            .map(([word]) => word);

        for (const keyword of sortedDescKeywords) {
            tagSet.add(keyword);
        }
    }

    if (params.genre) {
        tagSet.add(params.genre.toLowerCase());
    }

    return Array.from(tagSet);
}
