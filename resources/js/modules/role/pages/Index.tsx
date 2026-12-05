import { Link, usePage } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus } from 'lucide-react';
import { DataTable } from '@/core/components/table/data-table';
import { RowActions } from '@/core/components/table/row-actions';
import { Button } from '@/core/components/ui/button';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { RoleIndexProps, RoleRow } from '../types';

export default function Index({ roles, filters }: RoleIndexProps) {
    const { can } = usePermission();
    const { errors } = usePage().props as { errors?: Record<string, string> };

    const columns: ColumnDef<RoleRow, unknown>[] = [
        {
            accessorKey: 'name',
            header: 'Role',
            enableSorting: true,
            cell: ({ row }) => (
                <div className="flex items-center gap-2">
                    <span className="font-medium">{row.original.label}</span>
                    {row.original.is_builtin && (
                        <span className="rounded-md bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground uppercase">
                            Bawaan
                        </span>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'users_count',
            header: 'Pengguna',
            enableSorting: true,
        },
        {
            accessorKey: 'permissions_count',
            header: 'Hak Akses',
            enableSorting: true,
            cell: ({ row }) =>
                row.original.is_locked
                    ? `Semua (${row.original.permissions_count})`
                    : row.original.permissions_count,
        },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <RowActions
                    label={row.original.label}
                    editHref={`/admin/roles/${row.original.id}/edit`}
                    deleteHref={`/admin/roles/${row.original.id}`}
                    canEdit={can('role.update')}
                    canDelete={can('role.delete') && !row.original.is_builtin}
                />
            ),
        },
    ];

    return (
        <AppLayout
            title="Role & Permission"
            breadcrumbs={[{ label: 'Role & Permission' }]}
        >
            <div className="space-y-4">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-semibold tracking-tight">
                            Role & Permission
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Atur hak akses setiap role pengguna.
                        </p>
                    </div>
                    {can('role.create') && (
                        <Button render={<Link href="/admin/roles/create" />}>
                            <Plus data-icon="inline-start" />
                            Tambah Role
                        </Button>
                    )}
                </div>

                {errors?.role && (
                    <p className="text-sm font-medium text-destructive">
                        {errors.role}
                    </p>
                )}

                <DataTable
                    columns={columns}
                    data={roles}
                    filters={filters}
                    emptyTitle="Belum ada role"
                    emptyDescription="Tambahkan role baru untuk mulai mengatur hak akses."
                />
            </div>
        </AppLayout>
    );
}
