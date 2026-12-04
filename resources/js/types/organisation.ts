export type OrganisationRole = 'owner' | 'manager' | 'employee';

export type TeamLeadOption = {
    id: number;
    name: string;
};

export type TeamMember = {
    id: number;
    name: string;
    email: string;
    role: OrganisationRole;
    manager: TeamLeadOption | null;
    manager_options: TeamLeadOption[];
    can_unassign_manager: boolean;
    is_current_user: boolean;
    joined_at: string | null;
    can: {
        update_role: boolean;
        remove: boolean;
    };
};

export type TeamFilters = {
    search: string;
    role: OrganisationRole | null;
    manager: string;
};

export type TeamInvitation = {
    id: number;
    email: string;
    role: OrganisationRole;
    invited_by: string | null;
    expires_at: string;
    is_expired: boolean;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: PaginationLink[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};

export type OrganisationContext = {
    current: {
        id: number;
        name: string;
        slug: string;
    } | null;
    role: OrganisationRole | null;
    can: {
        update: boolean;
        view_team: boolean;
        invite: boolean;
    };
};
