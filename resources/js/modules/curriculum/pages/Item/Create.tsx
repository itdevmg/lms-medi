import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { CurriculumForm } from '../../components/curriculum-form';

type WithOrg = Option & { organization_id: string };

export default function Create({ programs, semesters, courses }: { programs: WithOrg[]; semesters: Option[]; courses: WithOrg[] }) {
    return (
        <AppLayout title="Tambah matkul ke paket" breadcrumbs={[{ label: 'Paket Matkul', href: '/admin/curriculum' }, { label: 'Tambah' }]}>
            <CurriculumForm programs={programs} semesters={semesters} courses={courses} />
        </AppLayout>
    );
}
