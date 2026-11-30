export type Organisation = {
    id: number;
    name: string;
    slug: string;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type OrganisationRole = 'owner' | 'manager' | 'employee';

export type OrganisationMember = {
    id: number;
    name: string;
    email: string;
    role: OrganisationRole;
};

export type OrganisationContext = {
    current: {
        id: number;
        name: string;
        slug: string;
    } | null;
    role: OrganisationRole | null;
};
