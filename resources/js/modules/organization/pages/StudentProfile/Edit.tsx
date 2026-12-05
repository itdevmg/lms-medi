import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, EditProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { StudentProfileForm } from '../../components/student-profile-form';
import type { StudentProfile } from '../../types';

export default function Edit({ item, studyPrograms, branches }: EditProps<StudentProfile, { studyPrograms: Option[]; branches: BranchOption[] }>) {
    return (
        <AppLayout
            title="Ubah Profil Mahasiswa"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Profil Mahasiswa', href: `${ORGANIZATION_BASE}/student-profiles` },
                { label: 'Ubah' },
            ]}
        >
            <StudentProfileForm key={item.id} item={item} studyPrograms={studyPrograms} branches={branches} />
        </AppLayout>
    );
}
