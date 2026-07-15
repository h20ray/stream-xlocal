import { createI18n } from 'vue-i18n';

export const SUPPORTED_LOCALES = ['en', 'id'] as const;
export type Locale = (typeof SUPPORTED_LOCALES)[number];

const STORAGE_KEY = 'locale';

// Load resources/js/locales/{locale}/{namespace}.json into { locale: { namespace: messages } }
const files = import.meta.glob<Record<string, unknown>>('../locales/*/*.json', {
    eager: true,
    import: 'default',
});

const messages: Record<string, Record<string, unknown>> = {};

for (const [path, content] of Object.entries(files)) {
    const match = path.match(/locales\/([^/]+)\/([^/]+)\.json$/);

    if (!match) {
        continue;
    }

    const [, locale, namespace] = match;
    messages[locale] ??= {};
    messages[locale][namespace] = content;
}

function initialLocale(): Locale {
    if (typeof window === 'undefined') {
        return 'en';
    }

    const stored = window.localStorage.getItem(STORAGE_KEY);

    return SUPPORTED_LOCALES.includes(stored as Locale)
        ? (stored as Locale)
        : 'en';
}

export const i18n = createI18n({
    legacy: false,
    locale: initialLocale(),
    fallbackLocale: 'en',
    messages: messages as never,
});

export function setLocale(locale: Locale): void {
    i18n.global.locale.value = locale;

    if (typeof window !== 'undefined') {
        window.localStorage.setItem(STORAGE_KEY, locale);
        document.documentElement.lang = locale;
    }
}
