import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import { ActiveBadge } from '@/core/components/active-badge';
import { formatDate } from '@/lib/format';
import { ActivateButton } from '../../components/activate-button';
import type { IndexProps, Option } from '@/types/crud';
import { ACADEMIC_BASE, ACADEMIC_TABS } from '../../components/academic-tabs';
import type { Semester } from '../../types';

const BASE = `${ACADEMIC_BASE}/semesters`;

export default function Index({ items, filters, years }: IndexProps<Semester, { years: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Semester, unknown>[] = [
        { accessorKey: 'name', header: 'Semester', enableSorting: true },
        { accessorKey: 'academic_year_name', header: 'Tahun Akademik' },
        { accessorKey: 'start_date', header: 'Mulai', enableSorting: true, cell: ({ row }) => formatDate(row.original.start_date) },
        { accessorKey: 'end_date', header: 'Selesai', enableSorting: true, cell: ({ row }) => formatDate(row.original.end_date) },
        { accessorKey: 'is_active', header: 'Status', cell: ({ row }) => <ActiveBadge active={row.original.is_active} /> },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="academic"
                    id={row.original.id}
                    label={`${row.original.name} ${row.original.academic_year_name}`}
                    deleteDescription="Semester aktif tidak dapat dihapus."
                    extra={<ActivateButton url={`${BASE}/${row.original.id}/activate`} active={row.original.is_active} label={row.original.name} />}
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'academic_year_id', label: 'Tahun akademik', allLabel: 'Semua tahun', options: years, width: 'w-44' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Academic Period"
            title="Semester"
            description="Semester berada di dalam tahun akademik; hanya satu semester aktif dan tahun induknya harus aktif."
            tabs={ACADEMIC_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Semester"
            canCreate={can('academic.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada semester"
            emptyDescription="Tambahkan semester di dalam tahun akademik."
        />
    );
}
