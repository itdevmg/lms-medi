import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { BranchForm } from '../../components/branch-form';

export default function Create({ organizations }: { organizations: Option[] }) {
    return (
        <AppLayout
            title="Tambah Cabang"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Cabang', href: `${ORGANIZATION_BASE}/branches` },
                { label: 'Tambah' },
            ]}
        >
            <BranchForm organizations={organizations} />
        </AppLayout>
    );
}
