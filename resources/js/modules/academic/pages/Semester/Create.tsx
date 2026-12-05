import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { ACADEMIC_BASE } from '../../components/academic-tabs';
import { SemesterForm } from '../../components/semester-form';

export default function Create({ years }: { years: Option[] }) {
    return (
        <AppLayout
            title="Tambah Semester"
            breadcrumbs={[
                { label: 'Academic Period' },
                { label: 'Semester', href: `${ACADEMIC_BASE}/semesters` },
                { label: 'Tambah' },
            ]}
        >
            <SemesterForm years={years} />
        </AppLayout>
    );
}
