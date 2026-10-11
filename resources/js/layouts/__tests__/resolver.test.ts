import { describe, expect, it } from 'vitest';
import {
    AppLayout,
    AuthLayout,
    FrontLayout,
    isAdminPageName,
    PartnerLayout,
    resolveLayout,
    SettingsLayout,
} from '@/layouts/resolver';

describe('isAdminPageName', () => {
    it('matches every admin page-name convention', () => {
        expect(isAdminPageName('admin/users/Index')).toBe(true);
        expect(isAdminPageName('admin/settings/General')).toBe(true);
        expect(isAdminPageName('reward/admin/Levels')).toBe(true);
        expect(isAdminPageName('xpet/admin/Index')).toBe(true);
        // Module control panels: /admin/* URLs but page names without "admin".
        expect(isAdminPageName('radio/Stations')).toBe(true);
        expect(isAdminPageName('radio/plugins/SanitizationManager')).toBe(true);
        expect(isAdminPageName('banner/Banners')).toBe(true);
    });

    it('does not match non-admin page names', () => {
        expect(isAdminPageName('Dashboard')).toBe(false);
        expect(isAdminPageName('front/Discover')).toBe(false);
        expect(isAdminPageName('partner/Overview')).toBe(false);
        expect(isAdminPageName('auth/Login')).toBe(false);
        expect(isAdminPageName('settings/Profile')).toBe(false);
        // Front-site radio pages live under front/, never under radio/.
        expect(isAdminPageName('front/radio/Guide')).toBe(false);
    });
});

describe('resolveLayout', () => {
    it('binds the admin shell to every admin page-name convention', () => {
        const adminNames = [
            'admin/users/Index',
            'admin/users/Create',
            'admin/users/Edit',
            'admin/settings/General',
            'admin/settings/Theme',
            'admin/settings/Pwa',
            'radio/Stations',
            'radio/CreateWizard',
            'radio/Edit',
            'radio/Categories',
            'radio/Imports',
            'radio/Monitoring',
            'radio/Analytics',
            'radio/Plugins',
            'radio/Integrations',
            'radio/LyricsManager',
            'radio/Settings',
            'radio/plugins/SanitizationManager',
            'banner/Banners',
            'banner/Settings',
            'banner/Analytics',
            'reward/admin/Settings',
            'reward/admin/Levels',
            'reward/admin/Ledger',
            'reward/admin/Sessions',
            'xpet/admin/Index',
        ];

        for (const name of adminNames) {
            expect(resolveLayout(name), `layout for ${name}`).toBe(AppLayout);
        }
    });

    it('falls back to the admin shell for the dashboard and unknown pages', () => {
        expect(resolveLayout('Dashboard')).toBe(AppLayout);
        expect(resolveLayout('Some/Future/Page')).toBe(AppLayout);
    });

    it('resolves the non-admin layouts', () => {
        expect(resolveLayout('Welcome')).toBeNull();
        expect(resolveLayout('auth/Login')).toBe(AuthLayout);
        expect(resolveLayout('front/Discover')).toBe(FrontLayout);
        expect(resolveLayout('partner/Overview')).toBe(PartnerLayout);
        expect(resolveLayout('settings/Profile')).toEqual([
            FrontLayout,
            SettingsLayout,
        ]);
    });
});
