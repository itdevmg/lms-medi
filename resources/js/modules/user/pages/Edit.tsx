import AppLayout from '@/core/layouts/authenticated-layout';
import { UserForm } from '../components/user-form';
import type { RoleOption, UserRow } from '../types';

interface EditProps {
    user: UserRow;
    roles: RoleOption[];
}

export default function Edit({ user, roles }: EditProps) {
    return (
        <AppLayout
            title={`Edit ${user.name}`}
            breadcrumbs={[
                { label: 'User Management', href: '/admin/users' },
                { label: user.name },
            ]}
        >
            <UserForm key={user.id} user={user} roles={roles} />
        </AppLayout>
    );
}
