import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { StudentProfileForm } from '../../components/student-profile-form';

export default function Create({ studyPrograms, branches }: { studyPrograms: Option[]; branches: BranchOption[] }) {
    return (
        <AppLayout
            title="Tambah Profil Mahasiswa"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Profil Mahasiswa', href: `${ORGANIZATION_BASE}/student-profiles` },
                { label: 'Tambah' },
            ]}
        >
            <StudentProfileForm studyPrograms={studyPrograms} branches={branches} />
        </AppLayout>
    );
}
