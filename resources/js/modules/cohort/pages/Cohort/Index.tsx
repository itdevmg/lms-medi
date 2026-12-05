import type { ColumnDef } from '@tanstack/react-table';
import { GraduationCap } from 'lucide-react';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { TableActionButton } from '@/core/components/table/table-action-button';
import { usePermission } from '@/core/hooks/use-permission';
import type { BranchOption, IndexProps, Option } from '@/types/crud';
import type { Cohort } from '../../types';

const BASE = '/admin/cohorts';

export default function Index({ items, filters, programs, branches }: IndexProps<Cohort, { programs: Option[]; branches: BranchOption[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Cohort, unknown>[] = [
        { accessorKey: 'name', header: 'Rombongan', enableSorting: true },
        { accessorKey: 'program_label', header: 'Program studi' },
        { accessorKey: 'cohort_year', id: 'cohort_year', header: 'Angkatan', enableSorting: true },
        { accessorKey: 'branch_name', header: 'Cabang' },
        { accessorKey: 'members', header: 'Mahasiswa' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="cohort"
                    id={row.original.id}
                    label={row.original.name}
                    deleteDescription="Rombongan dihapus (soft delete). Rombongan yang sudah punya class tidak dapat dihapus."
                    extra={can('cohort.provision') && <TableActionButton color="green" tooltip={`Daftar ulang ${row.original.name}`} icon={<GraduationCap className="h-3.5 w-3.5" />} href={`${BASE}/${row.original.id}/provision`} />}
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Rombongan"
            title="Rombongan"
            description="Kelompok mahasiswa dengan program studi, angkatan, dan cabang yang sama. Daftar ulang menyiapkan semua matkul paketnya sekaligus."
            createHref={`${BASE}/create`}
            createLabel="Tambah Rombongan"
            canCreate={can('cohort.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={[
                { key: 'study_program_id', label: 'Program studi', allLabel: 'Semua program', options: programs, width: 'w-56' },
                { key: 'branch_id', label: 'Cabang', allLabel: 'Semua cabang', options: branches, width: 'w-56' },
            ]}
            emptyTitle="Belum ada rombongan"
            emptyDescription="Buat rombongan per program studi, angkatan, dan cabang."
        />
    );
}
