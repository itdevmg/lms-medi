import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { UserScopeForm } from '../../components/user-scope-form';

export default function Create({ organizations, branches }: { organizations: Option[]; branches: BranchOption[] }) {
    return (
        <AppLayout
            title="Tambah Cakupan"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Cakupan Pengguna', href: `${ORGANIZATION_BASE}/user-scopes` },
                { label: 'Tambah' },
            ]}
        >
            <UserScopeForm organizations={organizations} branches={branches} />
        </AppLayout>
    );
}
