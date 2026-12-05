import AppLayout from '@/core/layouts/authenticated-layout';
import { RoleForm } from '../components/role-form';
import type { PermissionGroup } from '../types';

export default function Create({ catalog }: { catalog: PermissionGroup[] }) {
    return (
        <AppLayout
            title="Tambah Role"
            breadcrumbs={[
                { label: 'Role & Permission', href: '/admin/roles' },
                { label: 'Tambah' },
            ]}
        >
            <RoleForm catalog={catalog} />
        </AppLayout>
    );
}
