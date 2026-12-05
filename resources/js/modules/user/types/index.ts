import type { Paginated } from '@/core/components/table/data-table-pagination';

export interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string | null;
    is_active: boolean;
    is_self: boolean;
    can_manage: boolean;
    created_at: string | null;
}

export interface RoleOption {
    value: string;
    label: string;
}

export interface UserIndexProps {
    users: Paginated<UserRow>;
    filters: Record<string, string | undefined>;
    roles: RoleOption[];
}
