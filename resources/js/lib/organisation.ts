import type { OrganisationRole } from '@/types';

export const roleLabels: Record<OrganisationRole, string> = {
    owner: 'Owner',
    manager: 'Manager',
    employee: 'Employee',
};
