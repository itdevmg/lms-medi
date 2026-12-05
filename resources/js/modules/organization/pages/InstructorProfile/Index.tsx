import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { InstructorProfile } from '../../types';

const BASE = `${ORGANIZATION_BASE}/instructor-profiles`;

export default function Index({ items, filters, organizations }: IndexProps<InstructorProfile, { organizations: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<InstructorProfile, unknown>[] = [
        { accessorKey: 'employee_number', header: 'NIP', enableSorting: true },
        { accessorKey: 'user_name', header: 'Nama' },
        { accessorKey: 'user_email', header: 'Email' },
        { accessorKey: 'organization_name', header: 'Organisasi' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={row.original.user_name}
                    deleteDescription="Profil dosen akan dihapus (data akun pengguna tidak ikut terhapus)."
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'organization_id', label: 'Organisasi', allLabel: 'Semua organisasi', options: organizations, width: 'w-52' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Profil Dosen"
            description="Data dosen (NIP) yang terikat ke organisasi; dosen dapat ditugaskan mengajar di beberapa cabang."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Profil Dosen"
            canCreate={can('organization.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada profil dosen"
            emptyDescription="Hubungkan akun Instructor dengan organisasi."
        />
    );
}
