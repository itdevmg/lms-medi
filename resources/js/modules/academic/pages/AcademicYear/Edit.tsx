import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps } from '@/types/crud';
import { ACADEMIC_BASE } from '../../components/academic-tabs';
import { AcademicYearForm } from '../../components/academic-year-form';
import type { AcademicYear } from '../../types';

export default function Edit({ item }: EditProps<AcademicYear>) {
    return (
        <AppLayout
            title="Ubah Tahun Akademik"
            breadcrumbs={[
                { label: 'Academic Period' },
                { label: 'Tahun Akademik', href: `${ACADEMIC_BASE}/years` },
                { label: 'Ubah' },
            ]}
        >
            <AcademicYearForm key={item.id} item={item} />
        </AppLayout>
    );
}
