export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type UserItem = {
    id: number;
    name: string;
    email: string;
    total_sessions: number;
    active_sessions_count: number;
    total_eligible_seconds: number;
    total_rewarded_seconds: number;
    last_heartbeat_at: string | null;
};

export type SessionLogItem = {
    id: string;
    station_id: number;
    station_name: string;
    status: string;
    started_at: string;
    last_heartbeat_at: string;
    ended_at: string | null;
    sequence_number: number;
    eligible_seconds: number;
    rewarded_seconds: number;
};

export type SelectedUser = {
    id: number;
    name: string;
    email: string;
    total_sessions: number;
    sessions_returned: number;
    sessions_limit: number;
    sessions_has_more: boolean;
    sessions_truncated: boolean;
};

export type UsersPaginator = {
    data: UserItem[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

export type SessionsPaginator = {
    data: SessionLogItem[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

export type SessionsPageProps = {
    users: UsersPaginator;
    stats: {
        active_count: number;
        total_sessions: number;
        total_users: number;
        total_eligible_hours: number;
    };
    filters: {
        search?: string;
        status?: string;
        user_id?: string | number;
        session_page?: number;
    };
    selectedUser?: SelectedUser | null;
    selectedUserSessions?: SessionsPaginator | null;
};
