import { Link, usePage } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Plus } from 'lucide-react';
import type { ReactNode } from 'react';
import { SectionTabs } from '@/core/components/section-tabs';
import type { TabItem } from '@/core/components/section-tabs';
import { Button } from '@/core/components/ui/button';
import AppLayout from '@/core/layouts/authenticated-layout';
import { DataTable } from './data-table';
import type { TableFilter } from './data-table';
import type { Paginated } from './data-table-pagination';

interface ResourceIndexProps<T> {
    moduleLabel: string;
    title: string;
    description: string;
    tabs?: TabItem[];
    createHref: string;
    createLabel: string;
    canCreate: boolean;
    /** Konten tambahan di atas tabel (mis. panel ringkasan). */
    beforeTable?: ReactNode;
    columns: ColumnDef<T, unknown>[];
    data: Paginated<T>;
    filters: Record<string, string | undefined>;
    tableFilters?: TableFilter[];
    emptyTitle: string;
    emptyDescription: string;
}

/** Halaman daftar master standar: tab modul, judul, tombol tambah, galat aturan bisnis, dan DataTable. */
export function ResourceIndex<T>({
    moduleLabel,
    title,
    description,
    tabs,
    createHref,
    createLabel,
    canCreate,
    beforeTable,
    columns,
    data,
    filters,
    tableFilters,
    emptyTitle,
    emptyDescription,
}: ResourceIndexProps<T>) {
    const { errors } = usePage().props as { errors?: Record<string, string> };

    return (
        <AppLayout title={title} breadcrumbs={[{ label: moduleLabel }, { label: title }]}>
            <div className="space-y-4">
                {tabs && tabs.length > 0 && <SectionTabs tabs={tabs} />}

                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-semibold tracking-tight">{title}</h1>
                        <p className="text-sm text-muted-foreground">{description}</p>
                    </div>
                    {canCreate && (
                        <Button render={<Link href={createHref} />}>
                            <Plus data-icon="inline-start" />
                            {createLabel}
                        </Button>
                    )}
                </div>

                {/* Halaman daftar tidak punya field form: setiap galat adalah aturan bisnis (mis. status tidak boleh berpindah). */}
                {Object.values(errors ?? {})[0] && (
                    <p className="text-sm font-medium text-destructive">{Object.values(errors ?? {})[0]}</p>
                )}

                {beforeTable}

                <DataTable
                    columns={columns}
                    data={data}
                    filters={filters}
                    tableFilters={tableFilters}
                    emptyTitle={emptyTitle}
                    emptyDescription={emptyDescription}
                />
            </div>
        </AppLayout>
    );
}
