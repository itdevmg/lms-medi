import { Link, usePage } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus } from 'lucide-react';
import { ActiveBadge } from '@/core/components/active-badge';
import { DataTable } from '@/core/components/table/data-table';
import { RowActions } from '@/core/components/table/row-actions';
import { Button } from '@/core/components/ui/button';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { UserIndexProps, UserRow } from '../types';

export default function Index({ users, filters, roles }: UserIndexProps) {
    const { can } = usePermission();
    const { errors } = usePage().props as { errors?: Record<string, string> };

    const columns: ColumnDef<UserRow, unknown>[] = [
        {
            accessorKey: 'name',
            header: 'Nama',
            enableSorting: true,
            cell: ({ row }) => (
                <div className="flex items-center gap-2">
                    <span className="font-medium">{row.original.name}</span>
                    {row.original.is_self && (
                        <span className="rounded-md bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground uppercase">
                            Anda
                        </span>
                    )}
                </div>
            ),
        },
        { accessorKey: 'email', header: 'Email', enableSorting: true },
        {
            accessorKey: 'role_label',
            header: 'Role',
            cell: ({ row }) => row.original.role_label ?? '-',
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => <ActiveBadge active={row.original.is_active} />,
        },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <RowActions
                    label={row.original.name}
                    editHref={`/admin/users/${row.original.id}/edit`}
                    deleteHref={`/admin/users/${row.original.id}`}
                    canEdit={can('user.update') && row.original.can_manage}
                    canDelete={
                        can('user.delete') &&
                        row.original.can_manage &&
                        !row.original.is_self
                    }
                    deleteDescription="Akun akan dinonaktifkan dan seluruh sesi login pengguna diakhiri."
                />
            ),
        },
    ];

    return (
        <AppLayout
            title="User Management"
            breadcrumbs={[{ label: 'User Management' }]}
        >
            <div className="space-y-4">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-semibold tracking-tight">
                            User Management
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola akun pengguna dan role.
                        </p>
                    </div>
                    {can('user.create') && (
                        <Button render={<Link href="/admin/users/create" />}>
                            <Plus data-icon="inline-start" />
                            Tambah Pengguna
                        </Button>
                    )}
                </div>

                {errors?.user && (
                    <p className="text-sm font-medium text-destructive">
                        {errors.user}
                    </p>
                )}

                <DataTable
                    columns={columns}
                    data={users}
                    filters={filters}
                    tableFilters={[
                        {
                            key: 'role',
                            label: 'Role',
                            allLabel: 'Semua role',
                            options: roles,
                            width: 'w-40',
                        },
                    ]}
                    emptyTitle="Belum ada pengguna"
                    emptyDescription="Tambahkan pengguna untuk memberi akses ke sistem."
                />
            </div>
        </AppLayout>
    );
}
