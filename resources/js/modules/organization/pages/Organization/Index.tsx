import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { IndexProps } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { Organization } from '../../types';

const BASE = `${ORGANIZATION_BASE}/organizations`;

export default function Index({ items, filters }: IndexProps<Organization>) {
    const { can } = usePermission();

    const columns: ColumnDef<Organization, unknown>[] = [
        { accessorKey: 'code', header: 'Kode', enableSorting: true },
        { accessorKey: 'name', header: 'Nama', enableSorting: true },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={row.original.name}
                    deleteDescription="Organisasi yang masih memiliki cabang atau program studi tidak dapat dihapus."
                />
            ),
        },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Organisasi"
            description="Organisasi (kampus/organisasi) sebagai induk seluruh struktur."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Organisasi"
            canCreate={can('organization.create')}
            columns={columns}
            data={items}
            filters={filters}
            emptyTitle="Belum ada organisasi"
            emptyDescription="Tambahkan organisasi untuk memulai."
        />
    );
}
