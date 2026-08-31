import type { StationSettingsJson } from '@/types/radio';
import type { PlayerStation } from './types';

/**
 * Shape of a station as exposed by the public `StationResource` JSON and
 * consumed by the front pages (Home, Discover, global search modal).
 * All three consumers share this contract; keep fields in sync with the
 * resource (`modules/Radio/Http/Resources/StationResource.php`).
 */
export interface StationLike {
    id: number;
    name: string;
    frequency?: string | null;
    slug: string;
    country: string | null;
    city?: string | null;
    genre: string | null;
    language?: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    primary_color: string | null;
    secondary_color: string | null;
    api_base_url: string | null;
    station_identifier: string | null;
    provider?: string | null;
    supports_requests?: boolean;
    is_premium?: boolean;
    is_verified?: boolean;
    custom_slug?: string | null;
    route_alias?: string | null;
    settings_json?: StationSettingsJson;
    metadata?: {
        title: string;
        artist: string;
        listeners: number;
        artwork_url?: string | null;
    };
}

function toNumberOrNull(
    value: string | number | null | undefined,
): number | null {
    if (value === undefined || value === null) {
        return null;
    }

    return Number(value);
}

function toNumberOrZero(value: string | number | null | undefined): number {
    if (value === undefined || value === null) {
        return 0;
    }

    return Number(value);
}

/**
 * Convert a public station payload into the shape the player expects.
 * Shared by Home, Discover cards, and the global search modal so playback
 * wiring stays identical everywhere (a single source of truth).
 */
export function stationToPlayerStation(station: StationLike): PlayerStation {
    return {
        id: station.id,
        name: station.name,
        slug: station.slug,
        country: station.country,
        streamUrl: station.stream_url,
        logoUrl: station.logo_url,
        coverUrl: station.cover_url,
        cachedArtworkUrl: station.metadata?.artwork_url ?? null,
        initialTitle:
            station.metadata?.title && station.metadata.title !== 'Offline'
                ? station.metadata.title
                : '',
        initialArtist:
            station.metadata?.artist && station.metadata.artist !== 'Offline'
                ? station.metadata.artist
                : '',
        primaryColor: station.primary_color ?? null,
        secondaryColor: station.secondary_color ?? null,
        apiBaseUrl: station.api_base_url ?? null,
        stationIdentifier: station.station_identifier ?? null,
        provider: station.provider ?? null,
        genre: station.genre ?? null,
        supportsRequests: station.supports_requests ?? false,
        lyricsEnabled: station.settings_json?.lyrics_enabled ?? false,
        requestLocationRestrictionEnabled:
            station.settings_json?.request_location_restriction_enabled ??
            false,
        latitude: toNumberOrNull(station.settings_json?.latitude),
        longitude: toNumberOrNull(station.settings_json?.longitude),
        radiusMeters: toNumberOrNull(station.settings_json?.radius_meters),
        isPremium: station.is_premium,
        is_premium: station.is_premium,
        isVerified: station.is_verified,
        settings_json: station.settings_json,
        route_alias: station.route_alias ?? null,
        custom_slug: station.custom_slug ?? null,
        lyricsSyncOffset: toNumberOrZero(
            station.settings_json?.lyrics_sync_offset,
        ),
        metadataMethod: (station.settings_json?.metadata_method || 'auto') as
            'auto' | 'websocket' | 'sse' | 'polling',
    };
}
