import { describe, expect, it } from 'vitest';
import {
    detectSocialPlatform,
    formatSocialLinkSubtitle,
    isExternalHttpUrl,
    isSafeSocialHref,
    normalizeSocialLinks,
} from '@/lib/social';

describe('detectSocialPlatform', () => {
    it('detects common social, contact, and app store platforms from URLs', () => {
        expect(detectSocialPlatform('https://wa.me/628112921016')?.value).toBe(
            'whatsapp',
        );
        expect(
            detectSocialPlatform('https://www.instagram.com/usmjayafm')?.value,
        ).toBe('instagram');
        expect(
            detectSocialPlatform('https://www.tiktok.com/@usmjayafmsemarang')
                ?.value,
        ).toBe('tiktok');
        expect(
            detectSocialPlatform('https://youtube.com/@usmjayafm')?.value,
        ).toBe('youtube');
        expect(
            detectSocialPlatform(
                'https://www.facebook.com/profile.php?id=100080455686489',
            )?.value,
        ).toBe('facebook');
        expect(
            detectSocialPlatform(
                'https://play.google.com/store/apps/details?id=com.usm.jaya',
            )?.value,
        ).toBe('google-play');
        expect(
            detectSocialPlatform('https://apps.apple.com/app/id123456')?.value,
        ).toBe('app-store');
        expect(
            detectSocialPlatform('https://open.spotify.com/show/abc')?.value,
        ).toBe('spotify');
        expect(
            detectSocialPlatform('https://www.threads.net/@usmjayafm')?.value,
        ).toBe('threads');
    });

    it('detects tel: and mailto: schemes', () => {
        expect(detectSocialPlatform('tel:+628112921016')?.value).toBe('phone');
        expect(detectSocialPlatform('mailto:info@usmjayafm.com')?.value).toBe(
            'email',
        );
    });

    it('returns null for unknown or invalid URLs', () => {
        expect(detectSocialPlatform('https://example.com/about')).toBeNull();
        expect(detectSocialPlatform('not-a-url')).toBeNull();
        expect(detectSocialPlatform('')).toBeNull();
    });
});

describe('formatSocialLinkSubtitle', () => {
    it('formats http(s) hostnames without www and strips tel/mailto prefixes', () => {
        expect(
            formatSocialLinkSubtitle('https://www.instagram.com/usmjayafm'),
        ).toBe('instagram.com');
        expect(formatSocialLinkSubtitle('mailto:info@usmjayafm.com')).toBe(
            'info@usmjayafm.com',
        );
        expect(formatSocialLinkSubtitle('tel:+628112921016')).toBe(
            '+628112921016',
        );
    });
});

describe('isExternalHttpUrl', () => {
    it('returns true only for http and https URLs', () => {
        expect(isExternalHttpUrl('https://wa.me/628112921016')).toBe(true);
        expect(isExternalHttpUrl('http://wa.me/628112921016')).toBe(true);
        expect(isExternalHttpUrl('tel:+628112921016')).toBe(false);
        expect(isExternalHttpUrl('mailto:info@usmjayafm.com')).toBe(false);
    });
});

describe('normalizeSocialLinks', () => {
    it('passes list-shaped links through', () => {
        const link = {
            id: 'ig',
            icon: 'instagram',
            color: '#E1306C',
            label: 'Instagram',
            url: 'https://instagram.com/x',
        };

        expect(normalizeSocialLinks([link])).toEqual([link]);
    });

    it('upgrades a legacy platform map and drops empty entries', () => {
        const links = normalizeSocialLinks({
            instagram: 'https://instagram.com/x',
            facebook: '',
        });

        expect(links).toHaveLength(1);
        expect(links[0]).toMatchObject({
            id: 'instagram',
            icon: 'instagram',
            url: 'https://instagram.com/x',
        });
    });

    it('returns an empty list for null', () => {
        expect(normalizeSocialLinks(null)).toEqual([]);
    });
});

describe('isSafeSocialHref', () => {
    it('allows http(s), mailto and tel', () => {
        expect(isSafeSocialHref('https://x.com/a')).toBe(true);
        expect(isSafeSocialHref('mailto:a@b.c')).toBe(true);
        expect(isSafeSocialHref('tel:+62123')).toBe(true);
    });

    it('rejects script and data URLs', () => {
        expect(isSafeSocialHref('javascript:alert(1)')).toBe(false);
        expect(isSafeSocialHref(' JavaScript:alert(1)')).toBe(false);
        expect(isSafeSocialHref('data:text/html,x')).toBe(false);
    });
});
