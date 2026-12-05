import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { BranchOption, IndexProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { StudentProfile } from '../../types';

const BASE = `${ORGANIZATION_BASE}/student-profiles`;

export default function Index({ items, filters, studyPrograms, branches }: IndexProps<StudentProfile, { studyPrograms: Option[]; branches: BranchOption[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<StudentProfile, unknown>[] = [
        { accessorKey: 'nim', header: 'NIM', enableSorting: true },
        { accessorKey: 'user_name', header: 'Nama' },
        { accessorKey: 'user_email', header: 'Email' },
        { accessorKey: 'study_program_name', header: 'Program Studi' },
        { accessorKey: 'branch_name', header: 'Cabang', cell: ({ row }) => row.original.branch_name ?? '-' },
        { accessorKey: 'cohort_year', header: 'Angkatan', enableSorting: true },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={row.original.user_name}
                    deleteDescription="Profil mahasiswa akan dihapus (data akun pengguna tidak ikut terhapus)."
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'study_program_id', label: 'Program studi', allLabel: 'Semua program studi', options: studyPrograms, width: 'w-44' },
        { key: 'branch_id', label: 'Cabang', allLabel: 'Semua cabang', options: branches, width: 'w-52' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Profil Mahasiswa"
            description="Data domain mahasiswa (NIM, program studi, angkatan), terpisah dari akun pengguna."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Profil Mahasiswa"
            canCreate={can('organization.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada profil mahasiswa"
            emptyDescription="Hubungkan akun ber-role Student dengan program studi."
        />
    );
}
