import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import { CourseContentLink } from '../../components/course-content-link';
import { CourseStatusActions } from '../../components/course-status-actions';
import { CourseStatusBadge } from '../../components/course-status-badge';
import { CourseThumbnail } from '../../components/course-thumbnail';
import type { IndexProps, Option } from '@/types/crud';
import { COURSE_BASE, COURSE_TABS } from '../../components/course-tabs';
import type { Course } from '../../types';

const BASE = `${COURSE_BASE}/courses`;

export default function Index({ items, filters, categories, contexts, statuses, organizations }: IndexProps<Course, { categories: Option[]; contexts: Option[]; statuses: Option[]; organizations: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Course, unknown>[] = [
        { accessorKey: 'has_thumbnail', header: '', cell: ({ row }) => <CourseThumbnail id={row.original.id} has={row.original.has_thumbnail} title={row.original.title} /> },
        { accessorKey: 'code', header: 'Kode', enableSorting: true },
        {
            accessorKey: 'title',
            header: 'Judul',
            enableSorting: true,
            cell: ({ row }) => (
                <span className="flex items-center gap-2">
                    {row.original.title}
                    {row.original.is_template === '1' && <span className="rounded-md bg-violet-50 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">Template</span>}
                </span>
            ),
        },
        { accessorKey: 'category_name', header: 'Kategori', cell: ({ row }) => row.original.category_name ?? '-' },
        { accessorKey: 'organization_name', header: 'Organisasi / Cabang', cell: ({ row }) => `${row.original.organization_name ?? '-'}${row.original.branch_name ? ` · ${row.original.branch_name}` : ''}` },
        { accessorKey: 'status', header: 'Status', enableSorting: true, cell: ({ row }) => <CourseStatusBadge status={row.original.status} label={row.original.status_label} /> },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="course"
                    id={row.original.id}
                    label={row.original.title}
                    deleteDescription="Hanya course berstatus Draft yang dapat dihapus. Gunakan Arsipkan untuk course lain."
                    extra={<><CourseContentLink id={row.original.id} label={row.original.title} /><CourseStatusActions baseUrl={BASE} id={row.original.id} status={row.original.status} label={row.original.title} /></>}
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'status', label: 'Status', allLabel: 'Semua status', options: statuses, width: 'w-44' },
        { key: 'category_id', label: 'Kategori', allLabel: 'Semua kategori', options: categories, width: 'w-44' },
        { key: 'is_template', label: 'Template', allLabel: 'Semua course', options: [{ value: '1', label: 'Template pusat' }, { value: '0', label: 'Bukan template' }], width: 'w-44' },
        { key: 'organization_id', label: 'Organisasi', allLabel: 'Semua organisasi', options: organizations, width: 'w-44' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Courses"
            title="Course"
            description="Unit pembelajaran utama. Course baru berstatus Draft; hanya course Published yang bisa dibuatkan class."
            tabs={COURSE_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Course"
            canCreate={can('course.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada course"
            emptyDescription="Tambahkan course, lalu publikasikan agar bisa dibuatkan class."
        />
    );
}
