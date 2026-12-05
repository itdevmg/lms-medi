import type { ColumnDef } from '@tanstack/react-table';
import { LayoutPanelLeft } from 'lucide-react';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';
import type { BranchOption, IndexProps, Option } from '@/types/crud';
import { CLASS_ROOM_BASE } from '../../components/class-room-tabs';
import type { ClassRoom, CourseOption } from '../../types';

const BASE = `${CLASS_ROOM_BASE}/classes`;

export default function Index({ items, filters, courses, semesters, statuses, branches }: IndexProps<ClassRoom, { courses: CourseOption[]; semesters: Option[]; statuses: Option[]; branches: BranchOption[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<ClassRoom, unknown>[] = [
        { accessorKey: 'name', header: 'Nama', enableSorting: true },
        { accessorKey: 'course_label', header: 'Course' },
        { accessorKey: 'branch_name', header: 'Cabang', cell: ({ row }) => row.original.branch_name ?? '-' },
        { accessorKey: 'period_label', header: 'Periode' },
        { accessorKey: 'instructor_names', header: 'Instructor' },
        { accessorKey: 'status_label', id: 'status', header: 'Status', enableSorting: true },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="class"
                    id={row.original.id}
                    label={`${row.original.course_label} ${row.original.name}`}
                    deleteDescription="Class akan dihapus (soft delete). Data enrollment dan nilai tidak ikut terhapus."
                    extra={<TableActionButton color="green" tooltip={`Ruang kerja ${row.original.name}`} icon={<LayoutPanelLeft className="h-3.5 w-3.5" />} href={`/admin/classes/${row.original.id}/workspace`} />}
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'course_id', label: 'Course', allLabel: 'Semua course', options: courses, width: 'w-44' },
        { key: 'semester_id', label: 'Semester', allLabel: 'Semua semester', options: semesters, width: 'w-44' },
        { key: 'branch_id', label: 'Cabang', allLabel: 'Semua cabang', options: branches, width: 'w-52' },
        { key: 'status', label: 'Status', allLabel: 'Semua status', options: statuses, width: 'w-44' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Kelas"
            title="Class"
            description="Kelompok peserta pada course Published, lengkap dengan periode dan instructor."
            createHref={`${BASE}/create`}
            createLabel="Tambah Class"
            canCreate={can('class.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada class"
            emptyDescription="Buat class dari course yang sudah Published."
        />
    );
}
