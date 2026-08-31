import type { SocialLink, StationSettingsJson } from '@/types';

export interface GalleryImage {
    id: number;
    url: string;
    alt: string;
}

export interface RelatedStation {
    id: number;
    name: string;
    frequency?: string | null;
    slug: string;
    country: string | null;
    country_code: string | null;
    city?: string | null;
    genre: string | null;
    logo_url: string | null;
    stream_url: string;
    cover_url: string | null;
    listeners: number;
}

export interface StationProfile {
    id: number;
    name: string;
    frequency?: string | null;
    slug: string;
    country: string | null;
    country_code: string | null;
    genre: string | null;
    description: string | null;
    stream_url: string;
    logo_url: string | null;
    cover_url: string | null;
    banner_url: string | null;
    listeners: number;
    is_verified: boolean;
    is_premium?: boolean;
    custom_slug?: string | null;
    route_alias?: string | null;
    broadcast_year: number | null;
    social_links: SocialLink[];
    primary_color: string | null;
    secondary_color: string | null;
    api_base_url: string | null;
    station_identifier: string | null;
    provider?: string | null;
    metadata: {
        title: string;
        artist: string;
        artwork_url?: string | null;
        listeners?: number;
    } | null;
    supports_requests?: boolean;
    seo_title?: string | null;
    seo_description?: string | null;
    settings_json?: StationSettingsJson;
}
