export interface StationUrlParams {
    slug: string;
    country?: string | null;
    country_code?: string | null;
    is_premium?: boolean;
    isPremium?: boolean;
    custom_slug?: string | null;
    route_alias?: string | null;
}

/**
 * Get the canonical public URL for a station.
 * - Premium stations (or stations with custom slug/alias) use the short root URL: `/{alias}`
 * - Regular stations use the country-scoped URL: `/radio/{country}/{slug}`
 */
export function getPublicStationUrl(station: StationUrlParams): string {
    if (station.route_alias || station.is_premium || station.isPremium) {
        const alias =
            station.route_alias || station.custom_slug || station.slug;

        return `/${alias}`;
    }

    const country =
        (station.country_code ?? station.country)?.toLowerCase() || 'intl';

    return `/radio/${country}/${station.slug}`;
}
