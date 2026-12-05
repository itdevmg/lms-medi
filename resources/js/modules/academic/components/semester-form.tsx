import { ResourceForm } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import { ACADEMIC_BASE } from './academic-tabs';
import type { Semester } from '../types';

export function SemesterForm({ item, years }: { item?: Semester; years: Option[] }) {
    const base = `${ACADEMIC_BASE}/semesters`;

    return (
        <ResourceForm
            initial={{ academic_year_id: item?.academic_year_id ?? '', name: item?.name ?? '', start_date: item?.start_date ?? '', end_date: item?.end_date ?? '' }}
            fields={[
                { name: 'academic_year_id', label: 'Tahun akademik', type: 'select', options: years },
                { name: 'name', label: 'Nama', type: 'text', placeholder: 'mis. Ganjil' },
                { name: 'start_date', label: 'Tanggal mulai', type: 'date' },
                { name: 'end_date', label: 'Tanggal selesai', type: 'date' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Semester'}
        />
    );
}
