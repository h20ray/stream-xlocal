import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { i18n } from '@/lib/i18n';

/**
 * Replaces PHP-style format tokens in one pass, so letters inside an already
 * substituted value (the "m" in "December") are never replaced again.
 */
export function replaceTokens(
    format: string,
    values: Record<string, string>,
): string {
    return format.replace(/[A-Za-z]/g, (token) => values[token] ?? token);
}

export function useDateFormatter() {
    const page = usePage();

    const siteSettings = computed(
        () =>
            ((page.props as any).siteSettings as {
                timezone?: string;
                date_format?: string;
                time_format?: string;
            }) ?? {},
    );

    const dateFormat = computed(
        () => siteSettings.value.date_format || 'j F Y',
    );
    const timeFormat = computed(() => siteSettings.value.time_format || 'H:i');
    const timezone = computed(
        () => siteSettings.value.timezone || 'Asia/Jakarta',
    );

    const i18nLocale = computed(() =>
        i18n.global.locale.value === 'id' ? 'id-ID' : 'en-US',
    );

    function formatDate(iso: string | null | undefined): string {
        if (!iso) {
            return '';
        }

        try {
            const date = new Date(iso);
            const fmt = dateFormat.value;
            const tz = timezone.value;
            const pad = (n: number) => String(n).padStart(2, '0');

            const monthLong = date.toLocaleString(i18nLocale.value, {
                month: 'long',
                timeZone: tz,
            });
            const monthShort = date.toLocaleString(i18nLocale.value, {
                month: 'short',
                timeZone: tz,
            });

            const parts = new Intl.DateTimeFormat(i18nLocale.value, {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                timeZone: tz,
            }).formatToParts(date);

            let dayVal = date.getDate();
            let monthVal = date.getMonth() + 1;
            let yearVal = date.getFullYear();

            parts.forEach((p) => {
                if (p.type === 'day') {
                    dayVal = parseInt(p.value, 10);
                }

                if (p.type === 'month') {
                    monthVal = parseInt(p.value, 10);
                }

                if (p.type === 'year') {
                    yearVal = parseInt(p.value, 10);
                }
            });

            return replaceTokens(fmt, {
                F: monthLong,
                M: monthShort,
                j: String(dayVal),
                d: pad(dayVal),
                m: pad(monthVal),
                Y: String(yearVal),
            });
        } catch {
            return String(iso);
        }
    }

    function formatTime(iso: string | null | undefined): string {
        if (!iso) {
            return '';
        }

        try {
            const date = new Date(iso);
            const tz = timezone.value;
            const pad = (n: number) => String(n).padStart(2, '0');

            const parts = new Intl.DateTimeFormat('en-US', {
                hour: 'numeric',
                minute: 'numeric',
                second: 'numeric',
                hour12: false,
                timeZone: tz,
            }).formatToParts(date);

            let h24 = date.getHours();
            let min = date.getMinutes();
            let sec = date.getSeconds();

            parts.forEach((p) => {
                if (p.type === 'hour') {
                    h24 = parseInt(p.value, 10) % 24;
                }

                if (p.type === 'minute') {
                    min = parseInt(p.value, 10);
                }

                if (p.type === 'second') {
                    sec = parseInt(p.value, 10);
                }
            });

            const h12 = h24 % 12 || 12;

            return replaceTokens(timeFormat.value, {
                H: pad(h24),
                i: pad(min),
                s: pad(sec),
                g: String(h12),
                h: pad(h12),
                A: h24 >= 12 ? 'PM' : 'AM',
                a: h24 >= 12 ? 'pm' : 'am',
            });
        } catch {
            return String(iso);
        }
    }

    function formatDateTime(iso: string | null | undefined): string {
        if (!iso) {
            return '';
        }

        const dateStr = formatDate(iso);
        const timeStr = formatTime(iso);

        if (!dateStr) {
            return timeStr;
        }

        if (!timeStr) {
            return dateStr;
        }

        return `${dateStr}, ${timeStr}`;
    }

    return {
        formatDate,
        formatTime,
        formatDateTime,
        dateFormat,
        timeFormat,
        timezone,
    };
}
