import { usePage } from '@inertiajs/react';
import type { Auth } from '@/types/auth';

export function usePermission() {
    const { auth } = usePage<{ auth?: Auth }>().props;
    const permissions = auth?.permissions ?? [];

    const can = (permission: string): boolean => {
        return permissions.includes(permission);
    };

    const hasAnyPermission = (...perms: string[]): boolean => {
        return perms.some((p) => permissions.includes(p));
    };

    const hasAllPermissions = (...perms: string[]): boolean => {
        return perms.every((p) => permissions.includes(p));
    };

    return {
        permissions,
        can,
        hasAnyPermission,
        hasAllPermissions,
    };
}
