import {
    Globe,
    Link as LinkIcon,
    Mail,
    MessageSquare,
    Music,
    Phone,
    Radio,
    Send,
    Smartphone,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { SocialLink } from '@/types';

export interface SocialPlatformPreset {
    value: string;
    label: string;
    defaultColor: string;
    icon: string;
    domains?: string[];
    schemes?: string[];
}

export const SOCIAL_PLATFORM_PRESETS: SocialPlatformPreset[] = [
    {
        value: 'whatsapp',
        label: 'WhatsApp',
        defaultColor: '#25D366',
        icon: 'whatsapp',
        domains: ['wa.me', 'api.whatsapp.com', 'whatsapp.com'],
    },
    {
        value: 'instagram',
        label: 'Instagram',
        defaultColor: '#E1306C',
        icon: 'instagram',
        domains: ['instagram.com', 'instagr.am'],
    },
    {
        value: 'tiktok',
        label: 'TikTok',
        defaultColor: '#010101',
        icon: 'tiktok',
        domains: ['tiktok.com'],
    },
    {
        value: 'youtube',
        label: 'YouTube',
        defaultColor: '#FF0000',
        icon: 'youtube',
        domains: ['youtube.com', 'youtu.be'],
    },
    {
        value: 'facebook',
        label: 'Facebook',
        defaultColor: '#1877F2',
        icon: 'facebook',
        domains: ['facebook.com', 'fb.com', 'fb.me'],
    },
    {
        value: 'twitter',
        label: 'X / Twitter',
        defaultColor: '#000000',
        icon: 'twitter',
        domains: ['x.com', 'twitter.com'],
    },
    {
        value: 'threads',
        label: 'Threads',
        defaultColor: '#000000',
        icon: 'threads',
        domains: ['threads.net', 'threads.com'],
    },
    {
        value: 'spotify',
        label: 'Spotify',
        defaultColor: '#1DB954',
        icon: 'spotify',
        domains: ['open.spotify.com', 'spotify.com'],
    },
    {
        value: 'google-play',
        label: 'Google Play',
        defaultColor: '#01875F',
        icon: 'google-play',
        domains: ['play.google.com'],
    },
    {
        value: 'app-store',
        label: 'App Store',
        defaultColor: '#0D96F6',
        icon: 'app-store',
        domains: ['apps.apple.com'],
    },
    {
        value: 'telegram',
        label: 'Telegram',
        defaultColor: '#26A5E4',
        icon: 'send',
        domains: ['t.me', 'telegram.me'],
    },
    {
        value: 'discord',
        label: 'Discord',
        defaultColor: '#5865F2',
        icon: 'message-square',
        domains: ['discord.gg', 'discord.com'],
    },
    {
        value: 'linkedin',
        label: 'LinkedIn',
        defaultColor: '#0A66C2',
        icon: 'linkedin',
        domains: ['linkedin.com'],
    },
    {
        value: 'phone',
        label: 'Phone',
        defaultColor: '#16A34A',
        icon: 'phone',
        schemes: ['tel:'],
    },
    {
        value: 'email',
        label: 'Email',
        defaultColor: '#EA4335',
        icon: 'mail',
        schemes: ['mailto:'],
    },
    {
        value: 'website',
        label: 'Website',
        defaultColor: '#2563EB',
        icon: 'globe',
    },
    {
        value: 'custom',
        label: 'Custom Link',
        defaultColor: '#6B7280',
        icon: 'link',
    },
];

export const SOCIAL_ICON_OPTIONS = [
    { value: 'whatsapp', label: 'WhatsApp' },
    { value: 'instagram', label: 'Instagram' },
    { value: 'tiktok', label: 'TikTok' },
    { value: 'youtube', label: 'YouTube' },
    { value: 'facebook', label: 'Facebook' },
    { value: 'twitter', label: 'X / Twitter' },
    { value: 'threads', label: 'Threads' },
    { value: 'spotify', label: 'Spotify' },
    { value: 'google-play', label: 'Google Play' },
    { value: 'app-store', label: 'App Store' },
    { value: 'send', label: 'Telegram / Send' },
    { value: 'message-square', label: 'Discord / Chat' },
    { value: 'linkedin', label: 'LinkedIn' },
    { value: 'phone', label: 'Phone' },
    { value: 'mail', label: 'Email' },
    { value: 'music', label: 'Music' },
    { value: 'radio', label: 'Radio' },
    { value: 'smartphone', label: 'App / Mobile' },
    { value: 'globe', label: 'Globe / Website' },
    { value: 'link', label: 'Link' },
];

export function detectSocialPlatform(
    rawUrl: string,
): SocialPlatformPreset | null {
    const trimmed = rawUrl.trim();

    if (!trimmed) {
        return null;
    }

    const lower = trimmed.toLowerCase();

    for (const preset of SOCIAL_PLATFORM_PRESETS) {
        if (preset.schemes?.some((scheme) => lower.startsWith(scheme))) {
            return preset;
        }
    }

    try {
        const parsed = new URL(trimmed);
        const hostname = parsed.hostname.toLowerCase().replace(/^www\./, '');

        for (const preset of SOCIAL_PLATFORM_PRESETS) {
            if (
                preset.domains?.some(
                    (domain) =>
                        hostname === domain || hostname.endsWith(`.${domain}`),
                )
            ) {
                return preset;
            }
        }
    } catch {
        return null;
    }

    return null;
}

export function formatSocialLinkSubtitle(url: string): string {
    const trimmed = url.trim();
    const lower = trimmed.toLowerCase();

    if (lower.startsWith('mailto:')) {
        return trimmed.slice(7);
    }

    if (lower.startsWith('tel:')) {
        return trimmed.slice(4);
    }

    try {
        const parsed = new URL(trimmed);

        return parsed.hostname.replace(/^www\./, '');
    } catch {
        return url;
    }
}

export function isExternalHttpUrl(url: string): boolean {
    const lower = url.trim().toLowerCase();

    return lower.startsWith('http://') || lower.startsWith('https://');
}

/**
 * Whether a stored link is safe to bind to `href`. Mirrors the server's
 * ValidSocialLinkUrl rule, so rows saved before that rule existed (e.g. a
 * `javascript:` URL) are never rendered as clickable links.
 */
export function isSafeSocialHref(url: string): boolean {
    const lower = url.trim().toLowerCase();

    return (
        isExternalHttpUrl(lower) ||
        lower.startsWith('mailto:') ||
        lower.startsWith('tel:')
    );
}

export function getSocialIcon(iconName: string): Component {
    switch (iconName) {
        case 'music':
            return Music;
        case 'message-square':
            return MessageSquare;
        case 'send':
            return Send;
        case 'phone':
            return Phone;
        case 'mail':
            return Mail;
        case 'radio':
            return Radio;
        case 'smartphone':
            return Smartphone;
        case 'globe':
            return Globe;
        default:
            return LinkIcon;
    }
}

/**
 * Coerce stored `social_links` into the editor's list shape. Older rows may hold a
 * `{ platform: url }` map; those entries are upgraded using the matching preset.
 */
export function normalizeSocialLinks(
    value:
        | SocialLink[]
        | Record<string, SocialLink | string | null>
        | null
        | undefined,
): SocialLink[] {
    if (!value) {
        return [];
    }

    const entries: [string, SocialLink | string | null][] = Array.isArray(value)
        ? value.map((link, index) => [String(index), link])
        : Object.entries(value);
    const links: SocialLink[] = [];

    for (const [key, entry] of entries) {
        if (typeof entry === 'string') {
            const url = entry.trim();

            if (url === '') {
                continue;
            }

            const preset =
                SOCIAL_PLATFORM_PRESETS.find((p) => p.value === key) ??
                detectSocialPlatform(url) ??
                SOCIAL_PLATFORM_PRESETS[SOCIAL_PLATFORM_PRESETS.length - 1];

            links.push({
                id: key,
                icon: preset.icon,
                color: preset.defaultColor,
                label: preset.label,
                url,
            });
        } else if (entry && typeof entry === 'object') {
            links.push(entry);
        }
    }

    return links;
}
