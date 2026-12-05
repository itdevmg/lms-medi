import { ResourceForm } from '@/core/components/form/resource-form';
import { ACADEMIC_BASE } from './academic-tabs';
import type { AcademicYear } from '../types';

export function AcademicYearForm({ item }: { item?: AcademicYear }) {
    const base = `${ACADEMIC_BASE}/years`;

    return (
        <ResourceForm
            initial={{ name: item?.name ?? '', start_date: item?.start_date ?? '', end_date: item?.end_date ?? '' }}
            fields={[
                { name: 'name', label: 'Nama', type: 'text', placeholder: 'mis. 2026/2027' },
                { name: 'start_date', label: 'Tanggal mulai', type: 'date' },
                { name: 'end_date', label: 'Tanggal selesai', type: 'date' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Tahun Akademik'}
        />
    );
}
