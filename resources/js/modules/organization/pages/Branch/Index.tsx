import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { Branch } from '../../types';

const BASE = `${ORGANIZATION_BASE}/branches`;

export default function Index({ items, filters, organizations }: IndexProps<Branch, { organizations: Option[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<Branch, unknown>[] = [
        { accessorKey: 'code', header: 'Kode', enableSorting: true },
        { accessorKey: 'name', header: 'Nama', enableSorting: true },
        { accessorKey: 'organization_name', header: 'Organisasi' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={row.original.name}
                    deleteDescription="Cabang yang masih dipakai course, class, profil, atau cakupan pengguna tidak dapat dihapus."
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'organization_id', label: 'Organisasi', allLabel: 'Semua organisasi', options: organizations, width: 'w-44' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Cabang"
            description="Cabang milik organisasi (mis. cabang Mediterranean Bali). Cabang menentukan cakupan data."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Cabang"
            canCreate={can('organization.create')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada cabang"
            emptyDescription="Tambahkan cabang pada organisasi."
        />
    );
}
