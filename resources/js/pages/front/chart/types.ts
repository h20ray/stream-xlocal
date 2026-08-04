export type ChartMovement = 'up' | 'down' | 'new' | 'steady';

export interface ChartDeepLinks {
    spotify: string;
    apple_music: string;
    youtube_music: string;
}

export interface ChartTrack {
    rank: number;
    title: string;
    artist: string;
    genre: string | null;
    artwork_url: string | null;
    play_count: number;
    movement: ChartMovement;
    movement_delta: number;
    preview_url: string | null;
    deep_links: ChartDeepLinks;
}
