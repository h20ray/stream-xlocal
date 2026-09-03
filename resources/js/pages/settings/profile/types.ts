export type ProfileIdentityData = {
    name?: string;
    username: string;
    bio: string | null;
    location: string | null;
    website: string | null;
    avatar_url: string | null;
    banner_url: string | null;
    visibility: 'private' | 'public';
};
