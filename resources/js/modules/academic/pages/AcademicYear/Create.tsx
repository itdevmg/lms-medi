import AppLayout from '@/core/layouts/authenticated-layout';
import { ACADEMIC_BASE } from '../../components/academic-tabs';
import { AcademicYearForm } from '../../components/academic-year-form';

export default function Create() {
    return (
        <AppLayout
            title="Tambah Tahun Akademik"
            breadcrumbs={[
                { label: 'Academic Period' },
                { label: 'Tahun Akademik', href: `${ACADEMIC_BASE}/years` },
                { label: 'Tambah' },
            ]}
        >
            <AcademicYearForm />
        </AppLayout>
    );
}
