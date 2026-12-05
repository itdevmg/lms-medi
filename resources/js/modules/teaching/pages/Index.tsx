import { Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/core/components/table/data-table';
import { Button } from '@/core/components/ui/button';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { ClassRoom } from '@/modules/class-room/types';
import type { IndexProps } from '@/types/crud';

export default function Index({ items, filters }: IndexProps<ClassRoom>) {
    const columns: ColumnDef<ClassRoom, unknown>[] = [
        { accessorKey: 'name', header: 'Class', enableSorting: true },
        { accessorKey: 'course_label', header: 'Course' },
        { accessorKey: 'period_label', header: 'Periode' },
        { accessorKey: 'status_label', id: 'status', header: 'Status', enableSorting: true },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div className="flex justify-end">
                    <Button variant="outline" size="sm" className="h-11 px-4 md:h-7 md:px-2.5" render={<Link href={`/admin/classes/${row.original.id}/workspace`} />}>
                        Ruang kerja
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <AppLayout title="Kelas Saya" breadcrumbs={[{ label: 'Kelas Saya' }]}>
            <div className="space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Kelas Saya</h1>
                    <p className="text-sm text-muted-foreground">Class yang ditugaskan kepada Anda.</p>
                </div>
                <DataTable
                    columns={columns}
                    data={items}
                    filters={filters}
                    emptyTitle="Belum ada class"
                    emptyDescription="Anda belum ditugaskan pada class mana pun."
                />
            </div>
        </AppLayout>
    );
}
