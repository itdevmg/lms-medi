import AppLayout from '@/core/layouts/authenticated-layout';
import { UserForm } from '../components/user-form';
import type { RoleOption } from '../types';

export default function Create({ roles }: { roles: RoleOption[] }) {
    return (
        <AppLayout
            title="Tambah Pengguna"
            breadcrumbs={[
                { label: 'User Management', href: '/admin/users' },
                { label: 'Tambah Pengguna' },
            ]}
        >
            <UserForm roles={roles} />
        </AppLayout>
    );
}
