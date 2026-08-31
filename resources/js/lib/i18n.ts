import { createI18n } from 'vue-i18n';

export const SUPPORTED_LOCALES = ['en', 'id'] as const;
export type Locale = (typeof SUPPORTED_LOCALES)[number];

const STORAGE_KEY = 'locale';

// Load resources/js/locales/{locale}/{namespace}.json or {locale}/{namespace}/{subnamespace}.json
const files = import.meta.glob<Record<string, unknown>>(
    ['../locales/*/*.json', '../locales/*/*/*.json'],
    {
        eager: true,
        import: 'default',
    },
);

const messages: Record<string, Record<string, unknown>> = {};

for (const [path, content] of Object.entries(files)) {
    const subMatch = path.match(/locales\/([^/]+)\/([^/]+)\/([^/]+)\.json$/);

    if (subMatch) {
        const [, locale, namespace, subName] = subMatch;
        messages[locale] ??= {};
        messages[locale][namespace] ??= {};
        (messages[locale][namespace] as Record<string, unknown>)[subName] =
            content;
        continue;
    }

    const match = path.match(/locales\/([^/]+)\/([^/]+)\.json$/);

    if (!match) {
        continue;
    }

    const [, locale, namespace] = match;
    messages[locale] ??= {};
    messages[locale][namespace] = content;
}

function getSavedLocale(): Locale | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const stored = window.localStorage.getItem(STORAGE_KEY);

    return SUPPORTED_LOCALES.includes(stored as Locale)
        ? (stored as Locale)
        : null;
}

export const i18n = createI18n({
    legacy: false,
    locale: 'en',
    fallbackLocale: 'en',
    messages: messages as never,
});

/**
 * Resolve a translation key's message for the active locale directly from the
 * loaded messages. Used outside component setup (e.g. module-level composables)
 * where calling `i18n.global.t()` trips vue-tsc's "excessively deep type
 * instantiation" error on vue-i18n's recursive generics.
 */
export function translate(
    key: string,
    params?: Record<string, string | number>,
): string {
    const [namespace, ...rest] = key.split('.');
    const locale = i18n.global.locale.value as string;
    const fallback = i18n.global.fallbackLocale.value as string;
    const localeMessages = (messages[locale] ??
        messages[fallback] ??
        {}) as Record<string, unknown>;
    let node: unknown = localeMessages[namespace];

    for (const segment of rest) {
        if (
            node &&
            typeof node === 'object' &&
            segment in (node as Record<string, unknown>)
        ) {
            node = (node as Record<string, unknown>)[segment];
        } else {
            return key; // missing — return the key as a safe fallback
        }
    }

    let result = typeof node === 'string' ? node : key;

    if (params && typeof result === 'string') {
        for (const [pKey, pVal] of Object.entries(params)) {
            result = result.replaceAll(`{${pKey}}`, String(pVal));
        }
    }

    return result;
}

export function setLocale(locale: Locale): void {
    i18n.global.locale.value = locale;

    if (typeof window !== 'undefined') {
        window.localStorage.setItem(STORAGE_KEY, locale);
        document.documentElement.lang = locale;
    }
}

/**
 * Restore the user's locale after SSR hydration.
 *
 * Priority: 1) saved personal preference (localStorage),
 *           2) site default from admin settings (page props),
 *           3) 'en' hardcoded fallback.
 */
export function restoreSavedLocale(siteDefault?: string | null): void {
    const saved = getSavedLocale();

    if (saved) {
        i18n.global.locale.value = saved;
    } else if (
        siteDefault &&
        SUPPORTED_LOCALES.includes(siteDefault as Locale)
    ) {
        i18n.global.locale.value = siteDefault as Locale;
    }

    if (typeof window !== 'undefined') {
        document.documentElement.lang = i18n.global.locale.value;
    }
}
