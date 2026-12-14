export type User = {
    id: number;
    name: string;
    email: string;
    role?: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type ProfileSummary = {
    username: string;
    avatar_url: string | null;
    level: number;
    xp: number;
    points: number;
    coins: number;
    current_streak_days: number;
    profile_url: string;
};

export type RadioPermissions = {
    view: boolean;
    create: boolean;
    update: boolean;
    delete: boolean;
    monitor: boolean;
    manage: boolean;
};

export type Auth = {
    user: User;
    /** Super admin signed in as this user ("Login as"), if any. */
    impersonator: string | null;
    profile: ProfileSummary | null;
    can: {
        radio: RadioPermissions;
        /** Can open the partner station dashboard (/partner). */
        partner: boolean;
        reward?: {
            view: boolean;
            manage: boolean;
        };
    } | null;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
