import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { OrganizationForm } from '../../components/organization-form';
import type { Organization } from '../../types';

export default function Edit({ item }: EditProps<Organization>) {
    return (
        <AppLayout
            title="Ubah Organisasi"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Organisasi', href: `${ORGANIZATION_BASE}/organizations` },
                { label: 'Ubah' },
            ]}
        >
            <OrganizationForm key={item.id} item={item} />
        </AppLayout>
    );
}
