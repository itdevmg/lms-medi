import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { BranchForm } from '../../components/branch-form';
import type { Branch } from '../../types';

export default function Edit({ item, organizations }: EditProps<Branch, { organizations: Option[] }>) {
    return (
        <AppLayout
            title="Ubah Cabang"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Cabang', href: `${ORGANIZATION_BASE}/branches` },
                { label: 'Ubah' },
            ]}
        >
            <BranchForm key={item.id} item={item} organizations={organizations} />
        </AppLayout>
    );
}
