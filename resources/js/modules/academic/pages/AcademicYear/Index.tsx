import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import { ActiveBadge } from '@/core/components/active-badge';
import { formatDate } from '@/lib/format';
import { ActivateButton } from '../../components/activate-button';
import type { IndexProps } from '@/types/crud';
import { ACADEMIC_BASE, ACADEMIC_TABS } from '../../components/academic-tabs';
import type { AcademicYear } from '../../types';

const BASE = `${ACADEMIC_BASE}/years`;

export default function Index({ items, filters }: IndexProps<AcademicYear>) {
    const { can } = usePermission();

    const columns: ColumnDef<AcademicYear, unknown>[] = [
        { accessorKey: 'name', header: 'Tahun', enableSorting: true },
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
                    label={row.original.name}
                    deleteDescription="Tahun akademik aktif atau yang masih memiliki semester tidak dapat dihapus."
                    extra={<ActivateButton url={`${BASE}/${row.original.id}/activate`} active={row.original.is_active} label={row.original.name} />}
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Academic Period"
            title="Tahun Akademik"
            description="Hanya satu tahun akademik yang aktif; mengaktifkan yang baru menonaktifkan yang lain."
            tabs={ACADEMIC_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Tahun Akademik"
            canCreate={can('academic.create')}
            columns={columns}
            data={items}
            filters={filters}
            emptyTitle="Belum ada tahun akademik"
            emptyDescription="Tambahkan tahun akademik, lalu aktifkan salah satunya."
        />
    );
}
