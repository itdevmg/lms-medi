import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { ACADEMIC_BASE } from '../../components/academic-tabs';
import { SemesterForm } from '../../components/semester-form';
import type { Semester } from '../../types';

export default function Edit({ item, years }: EditProps<Semester, { years: Option[] }>) {
    return (
        <AppLayout
            title="Ubah Semester"
            breadcrumbs={[
                { label: 'Academic Period' },
                { label: 'Semester', href: `${ACADEMIC_BASE}/semesters` },
                { label: 'Ubah' },
            ]}
        >
            <SemesterForm key={item.id} item={item} years={years} />
        </AppLayout>
    );
}
