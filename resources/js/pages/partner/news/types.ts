/**
 * Prop shapes sent by the partner newsroom controllers
 * (modules/News/Http/Controllers/Partner, NewsroomPresenter).
 */
export type NewsPostStatus =
    'draft' | 'pending' | 'scheduled' | 'published' | 'trash';

export interface NewsStation {
    id: number;
    name: string;
    logo_url: string | null;
}

export interface NewsViewer {
    role: string | null;
    role_label: string | null;
    can_manage_categories: boolean;
    can_manage_team: boolean;
    can_manage_all_posts: boolean;
}

export interface NewsCategoryNode {
    id: number;
    name: string;
    slug: string;
    parent_id: number | null;
    depth: number;
    posts_count: number;
}

export interface EditorPost {
    id: number;
    title: string;
    slug: string;
    body: string;
    excerpt: string | null;
    status: NewsPostStatus;
    status_label: string;
    is_featured: boolean;
    featured_image_url: string | null;
    published_at: string | null;
    author: string | null;
    updated_at: string | null;
    public_url: string | null;
    category_ids: number[];
    tags: string[];
}

export interface EditorCan {
    update: boolean;
    publish: boolean;
    submit_for_review: boolean;
    delete: boolean;
    feature: boolean;
    manage_categories: boolean;
}

export type SaveIntent = 'draft' | 'publish' | 'submit';

export interface EditorFormData {
    title: string;
    slug: string;
    body: string;
    excerpt: string;
    featured_image_url: string;
    is_featured: boolean;
    category_ids: number[];
    tags: string[];
    published_at: string;
}

/** Compact post row on the newsroom dashboard. */
export interface DashboardPost {
    id: number;
    title: string;
    status: NewsPostStatus;
    status_label: string;
    author: string | null;
    date: string | null;
    can_edit: boolean;
    public_url: string | null;
    view_count: number;
}

/** Post count per status tab; `all` excludes the trash. */
export type NewsStatusCounts = Record<NewsPostStatus | 'all', number>;

/** One newsroom card on the /partner/newsroom portal (NewsroomPortal). */
export interface PortalNewsroom extends NewsStation {
    role_label: string | null;
    /** Null when the viewer cannot review other members' posts. */
    pending_count: number | null;
    published_count: number;
    last_published_at: string | null;
    public_url: string | null;
}
