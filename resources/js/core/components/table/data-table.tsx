import { router } from '@inertiajs/react';
import {
    flexRender,
    getCoreRowModel,
    useReactTable,
} from '@tanstack/react-table';
import type { ColumnDef, SortingState } from '@tanstack/react-table';
import { ArrowDown, ArrowUp, ChevronsUpDown, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from 'cn';
import { Input } from '@/core/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/core/components/ui/table';
import { useIsMobile } from '@/core/hooks/use-mobile';
import { DataTableCards } from './data-table-cards';
import { DataTablePagination } from './data-table-pagination';
import type { Paginated } from './data-table-pagination';
import { FilterSelect } from './filter-select';
import type { SelectOption } from './filter-select';

export type TableFilter = {
    key: string;
    label: string;
    allLabel: string;
    options: SelectOption[];
    hideAll?: boolean;
    width?: string;
};

type Props<TData> = {
    columns: ColumnDef<TData, unknown>[];
    data: Paginated<TData>;
    url?: string;
    filters?: Record<string, string | number | string[] | undefined>;
    tableFilters?: TableFilter[];
    extraFilters?: ReactNode;
    belowFilters?: ReactNode;
    emptyTitle?: string;
    emptyDescription?: string;
    getRowId?: (row: TData, index: number) => string;
    columnSizing?: boolean;
    searchWidth?: string;
};

function SortIcon({ direction }: { direction: false | 'asc' | 'desc' }) {
    if (direction === 'asc') {
        return <ArrowUp className="h-3.5 w-3.5 text-primary" />;
    }

    if (direction === 'desc') {
        return <ArrowDown className="h-3.5 w-3.5 text-primary" />;
    }

    return (
        <ChevronsUpDown className="h-3.5 w-3.5 text-muted-foreground/50 transition-colors group-hover:text-foreground" />
    );
}

function EmptyState({ title, description }: { title: string; description: string }) {
    return (
        <div className="flex flex-col items-center justify-center gap-2.5 text-muted-foreground">
            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                <Search className="h-6 w-6 text-muted-foreground/70" />
            </div>
            <div>
                <p className="text-sm font-semibold text-foreground">{title}</p>
                <p className="mt-0.5 text-xs text-muted-foreground">{description}</p>
            </div>
        </div>
    );
}

export function DataTable<TData>({
    columns,
    data,
    url,
    filters = {},
    tableFilters = [],
    extraFilters,
    belowFilters,
    emptyTitle = 'Tidak ada data',
    emptyDescription = 'Ubah kata kunci pencarian atau filter.',
    getRowId,
    columnSizing = false,
    searchWidth,
}: Props<TData>) {
    const isMobile = useIsMobile();
    const target =
        url ?? (typeof window !== 'undefined' ? window.location.pathname : '');
    const [search, setSearch] = useState(String(filters.search ?? ''));

    const go = (
        next: Record<string, string | number | string[] | undefined>,
    ) => {
        router.get(
            target,
            { ...filters, ...next },
            { preserveState: true, replace: true },
        );
    };

    useEffect(() => {
        if (String(filters.search ?? '') === search) {
            return;
        }

        const timer = setTimeout(
            () => go({ search: search || undefined, page: undefined }),
            350,
        );

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const sorting: SortingState = filters.sort
        ? [{ id: String(filters.sort), desc: filters.direction === 'desc' }]
        : [];

    const table = useReactTable({
        data: data.data,
        columns,
        getCoreRowModel: getCoreRowModel(),
        manualPagination: true,
        manualFiltering: true,
        manualSorting: true,
        enableSortingRemoval: false,
        defaultColumn: { enableSorting: false },
        state: { sorting },
        onSortingChange: (updater) => {
            const next =
                typeof updater === 'function' ? updater(sorting) : updater;
            const column = next[0];

            go({
                sort: column?.id,
                direction: column ? (column.desc ? 'desc' : 'asc') : undefined,
                page: undefined,
            });
        },
        getRowId:
            getRowId ??
            ((row: any, index: number) =>
                row?.id != null ? String(row.id) : String(index)),
    });

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
                {/* Left: per-page + filters */}
                <div className="flex flex-wrap items-center gap-2">
                    <div className="flex items-center gap-1.5 sm:gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-sm shadow-2xs transition-colors hover:border-slate-300">
                        <span className="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">
                            Tampil
                        </span>
                        <div className="h-3.5 w-px bg-slate-200" />
                        <Select
                            value={String(filters.per_page ?? 10)}
                            onValueChange={(val) =>
                                go({ per_page: String(val), page: undefined })
                            }
                        >
                            <SelectTrigger className="h-7 w-12 sm:w-14 border-0 bg-transparent p-0 text-xs sm:text-sm font-medium text-slate-700 shadow-none ring-0 focus:ring-0 cursor-pointer">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent className="rounded-lg p-1 shadow-lg">
                                {[10, 25, 50, 100].map((size) => (
                                    <SelectItem
                                        key={size}
                                        value={size.toString()}
                                        className="rounded-md text-sm"
                                    >
                                        {size}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    {extraFilters}

                    {tableFilters.map((filter) => (
                        <FilterSelect
                            key={filter.key}
                            label={filter.label}
                            value={String(filters[filter.key] ?? '') || 'all'}
                            onChange={(value) =>
                                go({
                                    [filter.key]:
                                        value === 'all' ? undefined : value,
                                    page: undefined,
                                })
                            }
                            options={filter.options}
                            allLabel={filter.allLabel}
                            hideAll={filter.hideAll}
                            width={filter.width}
                        />
                    ))}
                </div>

                {/* Right: search */}
                <div className="flex items-center gap-1.5 sm:gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1 shadow-2xs transition-colors focus-within:border-corporate-700 focus-within:ring-2 focus-within:ring-corporate-700/20 hover:border-slate-300">
                    <Search className="h-4 w-4 shrink-0 text-slate-400 transition-colors" />
                    <Input
                        placeholder="Cari..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className={cn(
                            'h-7 border-0 bg-transparent p-0 text-sm shadow-none ring-0 placeholder:text-slate-400 focus-visible:ring-0',
                            searchWidth ?? 'w-36 sm:w-48',
                        )}
                    />
                    {search && (
                        <button
                            type="button"
                            onClick={() => setSearch('')}
                            aria-label="Hapus pencarian"
                            className="text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                        >
                            <X className="h-3.5 w-3.5" />
                        </button>
                    )}
                </div>
            </div>

            {belowFilters}

            {isMobile ? (
                table.getRowModel().rows.length ? (
                    <DataTableCards rows={table.getRowModel().rows} />
                ) : (
                    <div className="rounded-xl border border-slate-200/80 bg-white py-10 text-center shadow-xs">
                        <EmptyState title={emptyTitle} description={emptyDescription} />
                    </div>
                )
            ) : (
            <div className="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-xs">
                <Table
                    className={
                        columnSizing
                            ? 'w-auto min-w-full table-fixed'
                            : undefined
                    }
                >
                    <TableHeader className="bg-slate-50/90 border-b border-slate-200/80">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow
                                key={headerGroup.id}
                                className="border-slate-200/80 hover:bg-slate-50/90"
                            >
                                {headerGroup.headers.map((header, i) => (
                                    <TableHead
                                        key={header.id}
                                        className={`py-3.5 text-[11px] font-bold tracking-wider text-slate-500 uppercase ${
                                            i === 0 ? 'pl-5' : ''
                                        } ${i === headerGroup.headers.length - 1 ? 'pr-5' : ''}`}
                                    >
                                        {!header.isPlaceholder &&
                                            (header.column.getCanSort() ? (
                                                <button
                                                    type="button"
                                                    onClick={header.column.getToggleSortingHandler()}
                                                    className="group inline-flex cursor-pointer items-center gap-1.5 text-left font-semibold select-none"
                                                    aria-label={`Sort by ${header.column.id}`}
                                                >
                                                    {flexRender(
                                                        header.column.columnDef
                                                            .header,
                                                        header.getContext(),
                                                    )}
                                                    <SortIcon
                                                        direction={header.column.getIsSorted()}
                                                    />
                                                </button>
                                            ) : (
                                                flexRender(
                                                    header.column.columnDef
                                                        .header,
                                                    header.getContext(),
                                                )
                                            ))}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>

                    <TableBody>
                        {table.getRowModel().rows.length ? (
                            table.getRowModel().rows.map((row) => (
                                <TableRow
                                    key={row.id}
                                    className="border-b border-slate-100 bg-white transition-colors last:border-b-0 hover:bg-slate-50/70"
                                >
                                    {row.getVisibleCells().map((cell, i) => (
                                        <TableCell
                                            key={cell.id}
                                            className={`py-3.5 text-sm text-slate-700 ${
                                                i === 0 ? 'pl-5' : ''
                                            } ${i === row.getVisibleCells().length - 1 ? 'pr-5' : ''}`}
                                        >
                                            {flexRender(
                                                cell.column.columnDef.cell,
                                                cell.getContext(),
                                            )}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow className="hover:bg-transparent">
                                <TableCell
                                    colSpan={columns.length}
                                    className="h-44 text-center"
                                >
                                    <EmptyState title={emptyTitle} description={emptyDescription} />
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
            )}

            <DataTablePagination data={data} />
        </div>
    );
}
