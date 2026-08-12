export type ProfileInfo = {
    username: string;
    name: string;
    bio: string | null;
    location: string | null;
    website: string | null;
    avatar_url: string | null;
    banner_url: string | null;
    visibility: 'private' | 'public';
    member_since: string | null;
    is_owner: boolean;
};

export type Rewards = {
    points: number;
    xp: number;
    level: number;
    currentLevelXP: number;
    nextLevelXP: number;
    progress: number;
};

export type Stats = {
    totalEligibleSeconds: number;
    totalSessions: number;
    currentStreakDays: number;
};

export type StationCard = {
    id: number;
    name: string;
    slug: string;
    country: string | null;
    country_code?: string | null;
    genre: string | null;
    logo_url: string | null;
    is_premium: boolean;
    custom_slug?: string | null;
    route_alias?: string | null;
    listeners?: number;
    last_listened_at?: string | null;
};

export type HistoryItem = {
    id: string;
    type: string;
    amount: number;
    currency: string;
    created_at: string;
};
