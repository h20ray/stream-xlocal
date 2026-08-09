export interface SocialLink {
    id: string;
    icon: string;
    color: string;
    label: string;
    url: string;
}

/**
 * Per-station JSON settings persisted on `radio_stations.settings_json`.
 * Mirrors the validated keys in the admin create/update requests.
 */
export interface StationSettingsJson {
    lyrics_enabled?: boolean;
    request_location_restriction_enabled?: boolean;
    latitude?: string | number | null;
    longitude?: string | number | null;
    radius_meters?: string | number | null;
    lyrics_sync_offset?: string | number | null;
    pwa_icon_url?: string | null;
    metadata_method?: string | null;
    /** Premium text-effect: one of the Andoru catalog ids (e.g. 'aurora', 'glitch'). */
    title_effect?: string | null;
    /** Premium text-effect animation trigger. */
    title_effect_trigger?: 'hover' | 'click' | 'always' | null;
    /** PWA manifest brand color used as the effect seed color. */
    pwa_theme_color?: string | null;
    pwa_background_color?: string | null;
    [key: string]: unknown;
}
