import type { ColumnDef } from '@tanstack/react-table';
import { CrudRowActions } from '@/core/components/table/crud-row-actions';
import { ResourceIndex } from '@/core/components/table/resource-index';
import { usePermission } from '@/core/hooks/use-permission';
import type { BranchOption, IndexProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE, ORGANIZATION_TABS } from '../../components/organization-tabs';
import type { UserScope } from '../../types';

const BASE = `${ORGANIZATION_BASE}/user-scopes`;

export default function Index({ items, filters, organizations, branches }: IndexProps<UserScope, { organizations: Option[]; branches: BranchOption[] }>) {
    const { can } = usePermission();

    const columns: ColumnDef<UserScope, unknown>[] = [
        { accessorKey: 'user_name', header: 'Pengguna' },
        { accessorKey: 'user_email', header: 'Email' },
        { accessorKey: 'organization_name', header: 'Organisasi' },
        { accessorKey: 'branch_name', header: 'Cabang' },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <CrudRowActions
                    baseUrl={BASE}
                    permission="organization"
                    id={row.original.id}
                    label={`${row.original.user_name} · ${row.original.organization_name}`}
                    deleteDescription="Pengguna tidak lagi dapat melihat data pada cakupan ini."
                    editable={false}
                />
            ),
        },
    ];

    const tableFilters = [
        { key: 'organization_id', label: 'Organisasi', allLabel: 'Semua organisasi', options: organizations, width: 'w-44' },
        { key: 'branch_id', label: 'Cabang', allLabel: 'Semua cabang', options: branches, width: 'w-52' },
    ];

    return (
        <ResourceIndex
            moduleLabel="Organization"
            title="Cakupan Pengguna"
            description="Menentukan organisasi dan cabang yang datanya boleh dilihat/dikelola pengguna. Tanpa cakupan, pengguna non-pusat tidak melihat data apa pun."
            tabs={ORGANIZATION_TABS}
            createHref={`${BASE}/create`}
            createLabel="Tambah Cakupan"
            canCreate={can('organization.scope')}
            columns={columns}
            data={items}
            filters={filters}
            tableFilters={tableFilters}
            emptyTitle="Belum ada cakupan"
            emptyDescription="Tambahkan cakupan agar admin cabang/unit dapat bekerja pada data cabangnya."
        />
    );
}
