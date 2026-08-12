import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

const profileRef = vi.hoisted<{ value: ProfileSummary | null }>(() => ({
    value: null,
}));

vi.mock('@/composables/useProfile', () => ({
    useProfile: () => ({
        profile: profileRef,
        profileUrl: { value: '/x/andoru' },
    }),
}));

vi.mock('@/components/ui/avatar', () => ({
    Avatar: {
        name: 'Avatar',
        template: '<span data-test="avatar"><slot /></span>',
    },
    AvatarImage: {
        name: 'AvatarImage',
        props: ['src', 'alt'],
        template: '<img :src="src" :alt="alt" data-test="avatar-image" />',
    },
    AvatarFallback: {
        name: 'AvatarFallback',
        template: '<span data-test="avatar-fallback"><slot /></span>',
    },
}));

import { i18n } from '@/lib/i18n';
import type { ProfileSummary, User } from '@/types';
import UserInfo from '../UserInfo.vue';

describe('UserInfo', () => {
    const baseUser: User = {
        id: 1,
        name: 'Andoru Ray',
        email: 'andoru@example.com',
        email_verified_at: null,
        created_at: '2026-01-01T00:00:00.000000Z',
        updated_at: '2026-01-01T00:00:00.000000Z',
    };

    it('shows initials when no avatar is available anywhere', () => {
        profileRef.value = null;

        const wrapper = mount(UserInfo, {
            props: { user: baseUser },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="avatar-image"]').exists()).toBe(
            false,
        );
        expect(wrapper.find('[data-test="avatar-fallback"]').text()).toBe(
            'AR',
        );
    });

    it('falls back to the legacy user avatar when no profile exists', () => {
        profileRef.value = null;

        const wrapper = mount(UserInfo, {
            props: { user: { ...baseUser, avatar: '/legacy.png' } },
            global: { plugins: [i18n] },
        });

        expect(
            wrapper.find('[data-test="avatar-image"]').attributes('src'),
        ).toBe('/legacy.png');
    });

    it('prefers the profile avatar over the legacy user avatar', () => {
        profileRef.value = {
            username: 'andoru',
            avatar_url: '/profile.png',
            level: 1,
            xp: 0,
            points: 0,
            current_streak_days: 0,
            profile_url: '/x/andoru',
        };

        const wrapper = mount(UserInfo, {
            props: { user: { ...baseUser, avatar: '/legacy.png' } },
            global: { plugins: [i18n] },
        });

        expect(
            wrapper.find('[data-test="avatar-image"]').attributes('src'),
        ).toBe('/profile.png');
    });
});
