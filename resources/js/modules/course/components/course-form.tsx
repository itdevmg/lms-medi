import { ResourceForm } from '@/core/components/form/resource-form';
import type { BranchOption, Option } from '@/types/crud';
import { usePermission } from '@/core/hooks/use-permission';
import { COURSE_BASE } from './course-tabs';
import type { Course } from '../types';

interface CourseFormProps {
    item?: Course;
    categories: Option[];
    contexts: Option[];
    organizations: Option[];
    branches: BranchOption[];
}

const NO_BRANCH: Option = { value: 'none', label: '— Pusat / tanpa cabang —' };

const TEMPLATE_OPTIONS: Option[] = [
    { value: '0', label: 'Bukan template' },
    { value: '1', label: 'Template pusat (dipakai semua cabang)' },
];

export function CourseForm({ item, categories, contexts, organizations, branches }: CourseFormProps) {
    const base = `${COURSE_BASE}/courses`;
    const { can } = usePermission();

    return (
        <ResourceForm
            initial={{ code: item?.code ?? '', title: item?.title ?? '', category_id: item?.category_id ?? '', context: 'academic', description: item?.description ?? '', objectives: item?.objectives ?? '', organization_id: item?.organization_id ?? '', branch_id: item?.branch_id ?? '', is_template: item?.is_template ?? '0', thumbnail: null }}
            fields={(d) => [
                { name: 'code', label: 'Kode', type: 'text', placeholder: 'mis. IF101' },
                { name: 'title', label: 'Judul', type: 'text' },
                { name: 'category_id', label: 'Kategori', type: 'select', options: categories },
                { name: 'organization_id', label: 'Organisasi', type: 'select', options: organizations, resets: ['branch_id'] },
                {
                    name: 'branch_id',
                    label: 'Cabang (kosong = course pusat)',
                    type: 'select',
                    options: [NO_BRANCH, ...branches.filter((b) => b.organization_id === d.organization_id)],
                    hidden: d.organization_id === '',
                },
                {
                    name: 'is_template',
                    label: 'Template pusat',
                    type: 'select',
                    options: TEMPLATE_OPTIONS,
                    // Hanya pengelola template; dan hanya untuk course pusat (tanpa cabang).
                    hidden: !can('course.template') || (d.branch_id !== '' && d.branch_id !== 'none'),
                    hint: 'Materi inti template hanya dapat diubah pengelola pusat; dosen cabang menambah materi lokal pada kelasnya.',
                },
                { name: 'description', label: 'Deskripsi', type: 'textarea' },
                { name: 'objectives', label: 'Tujuan pembelajaran', type: 'textarea' },
                {
                    name: 'thumbnail',
                    label: 'Thumbnail (opsional)',
                    type: 'file',
                    accept: 'image/png,image/jpeg,image/webp',
                    hint: `JPG, PNG, atau WEBP, maks 2 MB.${item?.has_thumbnail ? ' Thumbnail sudah ada; kosongkan untuk mempertahankannya.' : ''}`,
                },
            ]}
            action={item ? `${base}/${item.id}` : base}
            method={item ? 'put' : 'post'}
            backHref={base}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Course'}
        />
    );
}
