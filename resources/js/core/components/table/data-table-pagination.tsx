import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/core/components/ui/button';

export type Paginated<T> = {
    data: T[];
    links?:
        | {
              first?: string | null;
              last?: string | null;
              prev?: string | null;
              next?: string | null;
          }
        | Array<{ url: string | null; label: string; active: boolean }>;
    meta?: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
    };
    current_page?: number;
    last_page?: number;
    from?: number | null;
    to?: number | null;
    total?: number;
    per_page?: number;
    prev_page_url?: string | null;
    next_page_url?: string | null;
};

export const DataTablePagination = <T,>({ data }: { data: Paginated<T> }) => {
    const currentPage = data.meta?.current_page ?? data.current_page ?? 1;
    const lastPage = data.meta?.last_page ?? data.last_page ?? 1;
    const from = data.meta?.from ?? data.from ?? 0;
    const to = data.meta?.to ?? data.to ?? 0;
    const total = data.meta?.total ?? data.total ?? 0;

    const isFirst = currentPage <= 1;
    const isLast = currentPage >= lastPage;

    let prevUrl: string | null = null;
    let nextUrl: string | null = null;

    if (data.links && !Array.isArray(data.links)) {
        prevUrl = data.links.prev ?? null;
        nextUrl = data.links.next ?? null;
    } else {
        prevUrl = data.prev_page_url ?? null;
        nextUrl = data.next_page_url ?? null;
    }

    if (total === 0) {
        return null;
    }

    const go = (url: string | null) => {
        if (url) {
            router.get(url, {}, { preserveState: true, replace: true });
        }
    };

    return (
        <div className="flex flex-col items-center justify-between gap-4 sm:flex-row">
            <p className="text-center text-xs text-slate-500 sm:text-left sm:text-sm">
                Menampilkan{' '}
                <span className="font-semibold text-slate-800">{from}</span>
                {' – '}
                <span className="font-semibold text-slate-800">{to}</span>
                {' dari '}
                <span className="font-semibold text-slate-800">{total}</span>
                {' data'}
            </p>

            <div className="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => go(prevUrl)}
                    disabled={isFirst || !prevUrl}
                    className="h-8 gap-1.5 rounded-lg border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 shadow-2xs transition-colors hover:bg-slate-50 hover:border-slate-300 disabled:opacity-40 cursor-pointer"
                >
                    <ChevronLeft className="h-3.5 w-3.5" />
                    <span>Sebelumnya</span>
                </Button>

                <div className="flex h-8 items-center rounded-lg border border-slate-200 bg-white px-3 shadow-2xs">
                    <span className="text-xs text-slate-500">
                        <span className="font-semibold text-slate-800">
                            {currentPage}
                        </span>
                        <span className="mx-1 text-slate-300">/</span>
                        <span className="font-medium text-slate-600">{lastPage}</span>
                    </span>
                </div>

                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => go(nextUrl)}
                    disabled={isLast || !nextUrl}
                    className="h-8 gap-1.5 rounded-lg border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 shadow-2xs transition-colors hover:bg-slate-50 hover:border-slate-300 disabled:opacity-40 cursor-pointer"
                >
                    <span>Berikutnya</span>
                    <ChevronRight className="h-3.5 w-3.5" />
                </Button>
            </div>
        </div>
    );
};
