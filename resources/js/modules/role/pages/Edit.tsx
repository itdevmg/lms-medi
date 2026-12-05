import AppLayout from '@/core/layouts/authenticated-layout';
import { RoleForm } from '../components/role-form';
import type { PermissionGroup, RoleDetail } from '../types';

interface EditProps {
    role: RoleDetail;
    catalog: PermissionGroup[];
}

export default function Edit({ role, catalog }: EditProps) {
    return (
        <AppLayout
            title={`Edit ${role.label}`}
            breadcrumbs={[
                { label: 'Role & Permission', href: '/admin/roles' },
                { label: role.label },
            ]}
        >
            <RoleForm key={role.id} role={role} catalog={catalog} />
        </AppLayout>
    );
}
