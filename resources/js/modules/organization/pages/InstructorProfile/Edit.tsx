import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { InstructorProfileForm } from '../../components/instructor-profile-form';
import type { InstructorProfile } from '../../types';

export default function Edit({ item, organizations }: EditProps<InstructorProfile, { organizations: Option[] }>) {
    return (
        <AppLayout
            title="Ubah Profil Dosen"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Profil Dosen', href: `${ORGANIZATION_BASE}/instructor-profiles` },
                { label: 'Ubah' },
            ]}
        >
            <InstructorProfileForm key={item.id} item={item} organizations={organizations} />
        </AppLayout>
    );
}
