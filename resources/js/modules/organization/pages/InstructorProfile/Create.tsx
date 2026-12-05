import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { InstructorProfileForm } from '../../components/instructor-profile-form';

export default function Create({ organizations }: { organizations: Option[] }) {
    return (
        <AppLayout
            title="Tambah Profil Dosen"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Profil Dosen', href: `${ORGANIZATION_BASE}/instructor-profiles` },
                { label: 'Tambah' },
            ]}
        >
            <InstructorProfileForm organizations={organizations} />
        </AppLayout>
    );
}
