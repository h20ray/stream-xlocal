import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import { edit } from '@/routes/profile';
import type { ProfileSummary } from '@/types';

/**
 * Shared identity summary for the app shell (header, sidebar, user menu).
 *
 * The profile row is created lazily on the user's first visit to
 * /settings/profile, so `profile` is null until then. `profileUrl` always
 * resolves: when no profile exists yet it points at the settings page where
 * the user creates one, so the "My Profile" entry stays discoverable.
 */
export function useProfile(): {
    profile: ComputedRef<ProfileSummary | null>;
    profileUrl: ComputedRef<string>;
} {
    const page = usePage();

    const profile = computed<ProfileSummary | null>(
        () =>
            (page.props.auth as { profile?: ProfileSummary | null }).profile ??
            null,
    );

    const profileUrl = computed<string>(
        () => profile.value?.profile_url ?? edit().url,
    );

    return { profile, profileUrl };
}
