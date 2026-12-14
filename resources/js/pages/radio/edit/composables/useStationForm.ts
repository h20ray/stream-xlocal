import { useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import {
    checkDiscoveryStatus,
    discover as discoverAction,
} from '@/actions/Modules/Radio/Http/Controllers/Admin/StationDiscoveryController';
import { normalizeAndoruTextEffectId } from '@/lib/andoruTextFxCatalog';
import {
    health as radioHealth,
    refresh as radioRefresh,
} from '@/routes/admin/radio';
import type { SocialLink } from '@/types';

export interface StationData {
    id: number;
    provider: string;
    name: string;
    frequency?: string | null;
    slug: string;
    description?: string;
    website?: string;
    country?: string;
    city?: string;
    language?: string;
    genre?: string;
    status: string;
    visibility: string;
    stream_url: string;
    api_base_url?: string;
    station_identifier?: string;
    mount_name?: string;
    codec?: string;
    bitrate?: number;
    supports_metadata: boolean;
    supports_history: boolean;
    supports_listeners: boolean;
    supports_artwork: boolean;
    supports_requests: boolean;
    is_premium?: boolean;
    is_verified?: boolean;
    premium_starts_at?: string | null;
    premium_ends_at?: string | null;
    verified_starts_at?: string | null;
    verified_ends_at?: string | null;
    social_links?: SocialLink[] | Record<string, SocialLink> | null;
    custom_slug?: string | null;
    route_alias?: string | null;
    logo_url?: string;
    banner_url?: string;
    cover_url?: string;
    category_id?: number;
    network_id?: number | null;
    is_network_parent?: boolean;
    network?: { id: number; name: string; slug: string } | null;
    tags: string[];
    collection_ids?: number[];
    metadata?: {
        title?: string;
        artist?: string;
    };
    primary_color?: string | null;
    secondary_color?: string | null;
    accent_color?: string | null;
    settings_json?: Record<string, any>;
    last_health_check?: string;
    last_metadata_sync?: string;
    health_status?: string;
}

export interface EditFormState {
    _method: string;
    provider: string;
    name: string;
    frequency: string;
    slug: string;
    description: string;
    website: string;
    country: string;
    city: string;
    language: string;
    genre: string;
    tags: string[];
    category_id: string;
    network_id: string;
    is_network_parent: boolean;
    custom_slug: string;
    collections: number[];
    status: string;
    visibility: string;
    stream_url: string;
    api_base_url: string;
    station_identifier: string;
    mount_name: string;
    codec: string;
    bitrate: number;
    supports_metadata: boolean;
    supports_history: boolean;
    supports_listeners: boolean;
    supports_artwork: boolean;
    supports_requests: boolean;
    is_premium: boolean;
    is_verified: boolean;
    premium_starts_at: string;
    premium_ends_at: string;
    verified_starts_at: string;
    verified_ends_at: string;
    social_links: SocialLink[];
    seo_title: string;
    seo_description: string;
    primary_color: string;
    secondary_color: string;
    accent_color: string;
    logo: File | null;
    banner: File | null;
    cover: File | null;
    pwa_icon: File | null;
    settings_json: Record<string, any>;
}

function formatIsoToLocalDate(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    try {
        const d = new Date(iso);
        const pad = (n: number) => String(n).padStart(2, '0');

        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    } catch {
        return '';
    }
}

export function useStationForm(station: { data: StationData }) {
    const { t } = useI18n();

    const rawTagsString = ref(station.data.tags.join(', '));
    const isDiscoveringStream = ref(false);
    const lastDiscoveredUrl = ref(station.data.stream_url || '');
    const isCheckingHealth = ref(false);
    const isRefreshingMetadata = ref(false);

    const formattedProvider = computed(() => {
        const raw = station.data.provider;

        if (!raw) {
            return '';
        }

        const map: Record<string, string> = {
            azuracast: 'AzuraCast',
            icecast: 'Icecast',
            shoutcast: 'Shoutcast',
            revma: 'Revma',
            radiojar: 'RadioJar',
            manual: 'Manual',
        };

        return (
            map[raw.toLowerCase()] || raw.charAt(0).toUpperCase() + raw.slice(1)
        );
    });

    const form = useForm<EditFormState>({
        _method: 'PUT',
        provider: station.data.provider,
        name: station.data.name,
        frequency: station.data.frequency || '',
        slug: station.data.slug,
        description: station.data.description || '',
        website: station.data.website || '',
        country: station.data.country || 'Indonesia',
        city: station.data.city || '',
        language: station.data.language || 'Bahasa Indonesia',
        genre: station.data.genre || '',
        tags: station.data.tags,
        category_id: station.data.category_id
            ? String(station.data.category_id)
            : '',
        network_id: station.data.network_id
            ? String(station.data.network_id)
            : '',
        is_network_parent: station.data.is_network_parent ?? false,
        custom_slug: station.data.route_alias || station.data.custom_slug || '',
        collections: station.data.collection_ids || [],
        status: station.data.status,
        visibility: station.data.visibility,

        stream_url: station.data.stream_url,
        api_base_url: station.data.api_base_url || '',
        station_identifier: station.data.station_identifier || '',
        mount_name: station.data.mount_name || '',
        codec: station.data.codec || '',
        bitrate: station.data.bitrate || 128,

        supports_metadata: station.data.supports_metadata ?? true,
        supports_history: station.data.supports_history ?? true,
        supports_listeners: station.data.supports_listeners ?? true,
        supports_artwork: station.data.supports_artwork ?? true,
        supports_requests: station.data.supports_requests ?? false,
        is_premium: station.data.is_premium ?? false,
        is_verified: station.data.is_verified ?? false,
        premium_starts_at: formatIsoToLocalDate(station.data.premium_starts_at),
        premium_ends_at: formatIsoToLocalDate(station.data.premium_ends_at),
        verified_starts_at: formatIsoToLocalDate(
            station.data.verified_starts_at,
        ),
        verified_ends_at: formatIsoToLocalDate(station.data.verified_ends_at),
        social_links: Array.isArray(station.data.social_links)
            ? station.data.social_links
            : Object.values(station.data.social_links ?? {}),

        seo_title: (station.data as any).seo_title || '',
        seo_description: (station.data as any).seo_description || '',

        primary_color: station.data.primary_color || '',
        secondary_color: station.data.secondary_color || '',
        accent_color: station.data.accent_color || '',

        logo: null as File | null,
        banner: null as File | null,
        cover: null as File | null,
        pwa_icon: null as File | null,

        settings_json: {
            artwork_source:
                station.data.settings_json?.artwork_source || 'auto',
            default_artwork_url:
                station.data.settings_json?.default_artwork_url || '',
            lyrics_enabled: station.data.settings_json?.lyrics_enabled ?? false,
            lyrics_provider:
                station.data.settings_json?.lyrics_provider || 'auto',
            lyrics_api_key: station.data.settings_json?.lyrics_api_key || '',
            lyrics_sync_offset:
                station.data.settings_json?.lyrics_sync_offset || 0,
            health_check_enabled:
                station.data.settings_json?.health_check_enabled ?? true,
            health_check_interval:
                station.data.settings_json?.health_check_interval || 15,
            metadata_sync_enabled:
                station.data.settings_json?.metadata_sync_enabled ?? true,
            metadata_sync_interval:
                station.data.settings_json?.metadata_sync_interval || 5,
            metadata_method:
                station.data.settings_json?.metadata_method || 'auto',
            metadata_source:
                station.data.settings_json?.metadata_source || 'auto',
            custom_title: station.data.settings_json?.custom_title || '',
            custom_artist: station.data.settings_json?.custom_artist || '',
            listener_source:
                station.data.settings_json?.listener_source || 'api_base_url',
            listener_stats_url:
                station.data.settings_json?.listener_stats_url || '',
            request_location_restriction_enabled:
                station.data.settings_json
                    ?.request_location_restriction_enabled ?? false,
            stream_proxy_enabled:
                station.data.settings_json?.stream_proxy_enabled ?? true,
            latitude: station.data.settings_json?.latitude ?? null,
            longitude: station.data.settings_json?.longitude ?? null,
            radius_meters: station.data.settings_json?.radius_meters ?? 10000,
            pwa_name: station.data.settings_json?.pwa_name || '',
            pwa_short_name: station.data.settings_json?.pwa_short_name || '',
            pwa_description: station.data.settings_json?.pwa_description || '',
            pwa_icon_url: station.data.settings_json?.pwa_icon_url || '',
            pwa_theme_color:
                station.data.settings_json?.pwa_theme_color || '#4f46e5',
            pwa_background_color:
                station.data.settings_json?.pwa_background_color || '#0f172a',
            title_effect: normalizeAndoruTextEffectId(
                station.data.settings_json?.title_effect || 'aurora',
            ),
            title_effect_trigger:
                station.data.settings_json?.title_effect_trigger || 'always',
        },
    });

    watch(rawTagsString, (val) => {
        form.tags = val
            .split(',')
            .map((t) => t.trim())
            .filter((t) => t.length > 0);
    });

    function submit() {
        form.post(`/admin/radio/stations/${station.data.id}`, {
            preserveScroll: true,
            onError: (errors) => {
                const firstMsg = Object.values(errors)[0];
                toast.error(firstMsg || t('radio.stations.save_failed'));
            },
        });
    }

    function checkHealth() {
        isCheckingHealth.value = true;
        router.post(
            radioHealth.url({ id: station.data.id }),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(t('radio.stations.validation_success'));
                },
                onError: () => {
                    toast.error(t('radio.stations.validation_failed'));
                },
                onFinish: () => {
                    isCheckingHealth.value = false;
                },
            },
        );
    }

    function refreshMetadata() {
        isRefreshingMetadata.value = true;
        router.post(
            radioRefresh.url({ id: station.data.id }),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(t('radio.stations.discovery_success'));
                },
                onError: () => {
                    toast.error(t('radio.stations.discovery_failed'));
                },
                onFinish: () => {
                    isRefreshingMetadata.value = false;
                },
            },
        );
    }

    async function autoDiscoverStreamDetails() {
        if (!form.stream_url) {
            return;
        }

        if (isDiscoveringStream.value) {
            return;
        }

        if (form.stream_url === lastDiscoveredUrl.value) {
            return;
        }

        lastDiscoveredUrl.value = form.stream_url;
        isDiscoveringStream.value = true;

        try {
            const csrfToken =
                (
                    document.querySelector(
                        'meta[name="csrf-token"]',
                    ) as HTMLMetaElement
                )?.content || '';
            const response = await fetch(discoverAction.url(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    url: form.stream_url,
                    provider: null,
                }),
            });

            const startData = await response.json();

            if (startData.token) {
                const statusResponse = await fetch(
                    checkDiscoveryStatus.url(startData.token),
                );
                const data = await statusResponse.json();

                if (data.status === 'success' && data.result) {
                    const res = data.result;

                    if (res.stream_url || res.streamUrl) {
                        form.stream_url = res.stream_url || res.streamUrl;
                    }

                    if (res.bitrate) {
                        form.bitrate = res.bitrate;
                    }

                    if (res.codec) {
                        form.codec = res.codec;
                    }

                    if (res.mount_name || res.mountName) {
                        form.mount_name = res.mount_name || res.mountName;
                    }

                    if (res.name && !form.name) {
                        form.name = res.name;
                    }

                    if (res.provider && res.provider !== 'unknown') {
                        form.provider = res.provider;
                    }

                    if (res.api_base_url) {
                        form.api_base_url = res.api_base_url;
                    }

                    if (res.station_identifier) {
                        form.station_identifier = res.station_identifier;
                    }

                    if (typeof res.supports_history === 'boolean') {
                        form.supports_history = res.supports_history;
                    }

                    if (typeof res.supports_listeners === 'boolean') {
                        form.supports_listeners = res.supports_listeners;
                    }

                    if (typeof res.supports_artwork === 'boolean') {
                        form.supports_artwork = res.supports_artwork;
                    }

                    if (typeof res.supports_requests === 'boolean') {
                        form.supports_requests = res.supports_requests;
                    }

                    if (typeof res.supports_metadata === 'boolean') {
                        form.supports_metadata = res.supports_metadata;
                    }

                    toast.success(t('radio.stations.auto_configure_success'));
                } else {
                    toast.error(
                        data.error || t('radio.stations.discovery_failed'),
                    );
                }
            } else {
                toast.error(t('radio.stations.discovery_failed'));
            }
        } catch {
            toast.error(t('radio.stations.discovery_failed'));
        } finally {
            isDiscoveringStream.value = false;
        }
    }

    return {
        form,
        rawTagsString,
        formattedProvider,
        isDiscoveringStream,
        isCheckingHealth,
        isRefreshingMetadata,
        submit,
        checkHealth,
        refreshMetadata,
        autoDiscoverStreamDetails,
    };
}
