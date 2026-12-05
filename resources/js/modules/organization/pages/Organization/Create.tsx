import AppLayout from '@/core/layouts/authenticated-layout';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { OrganizationForm } from '../../components/organization-form';

export default function Create() {
    return (
        <AppLayout
            title="Tambah Organisasi"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Organisasi', href: `${ORGANIZATION_BASE}/organizations` },
                { label: 'Tambah' },
            ]}
        >
            <OrganizationForm />
        </AppLayout>
    );
}
