export interface NewsStation {
    id: number;
    name: string;
    logo_url: string | null;
    banner_url: string | null;
    frequency: string | null;
    city: string | null;
    accent_color: string | null;
    public_url: string;
    news_url: string;
    rss_url: string;
}

export interface NewsTermLink {
    name: string;
    slug: string;
    url: string;
}

export interface NewsPostCardData {
    id: number;
    title: string;
    excerpt: string;
    url: string;
    image_url: string | null;
    is_featured: boolean;
    published_at: string | null;
    published_at_label: string | null;
    category: NewsTermLink | null;
}

export interface NewsArticleData {
    id: number;
    title: string;
    excerpt: string | null;
    body: string;
    url: string;
    canonical_url: string;
    image_url: string | null;
    published_at: string | null;
    published_at_label: string | null;
    author: string | null;
    categories: NewsTermLink[];
    tags: NewsTermLink[];
}

export interface NewsPaginated {
    data: NewsPostCardData[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface NewsSeoProps {
    title: string;
}

export interface StationLatestNewsData {
    index_url: string;
    posts: NewsPostCardData[];
}
