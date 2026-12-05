import { ResourceForm } from '@/core/components/form/resource-form';
import { COURSE_BASE } from './course-tabs';
import type { CourseCategory } from '../types';

export function CategoryForm({ item }: { item?: CourseCategory }) {
    const base = `${COURSE_BASE}/course-categories`;

    return (
        <ResourceForm
            initial={{ name: item?.name ?? '' }}
            fields={[
                { name: 'name', label: 'Nama', type: 'text' },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Kategori'}
        />
    );
}
