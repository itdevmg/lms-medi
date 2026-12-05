import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps } from '@/types/crud';
import { COURSE_BASE, COURSE_TABS } from '../../components/course-tabs';
import type { CourseCategory } from '../../types';

const BASE = `${COURSE_BASE}/course-categories`;

export default function Index({ items, filters }: IndexProps<CourseCategory>) {
    const { can } = usePermission();

    const columns: ColumnDef<CourseCategory, unknown>[] = [
        { accessorKey: 'name', header: 'Nama', enableSorting: true },
        { accessorKey: 'slug', header: 'Slug' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="course"
                    id={row.original.id}
                    label={row.original.name}
                    deleteDescription="Kategori yang masih dipakai course tidak dapat dihapus."
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Courses"
            title="Kategori Course"
            description="Pengelompokan course."
            tabs={COURSE_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Kategori"
            canCreate={can('course.create')}
            columns={columns}
            data={items}
            filters={filters}
            emptyTitle="Belum ada kategori"
            emptyDescription="Tambahkan kategori untuk mengelompokkan course."
        />
    );
}
