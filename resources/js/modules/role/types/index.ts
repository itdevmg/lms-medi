import type { Paginated } from '@/core/components/table/data-table-pagination';

export interface RoleRow {
    id: number;
    name: string;
    label: string;
    is_builtin: boolean;
    is_locked: boolean;
    users_count: number;
    permissions_count: number;
}

export interface RoleDetail extends RoleRow {
    permissions: string[];
}

export interface PermissionItem {
    name: string;
    label: string;
}

export interface PermissionGroup {
    key: string;
    name: string;
    group: string;
    permissions: PermissionItem[];
}

export interface RoleIndexProps {
    roles: Paginated<RoleRow>;
    filters: Record<string, string | undefined>;
}
