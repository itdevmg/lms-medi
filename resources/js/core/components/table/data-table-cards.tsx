import { flexRender } from '@tanstack/react-table';
import type { Cell, Row } from '@tanstack/react-table';

const isActions = <T,>(cell: Cell<T, unknown>) => cell.column.id === 'actions';

const labelOf = <T,>(cell: Cell<T, unknown>): string => {
    const header = cell.column.columnDef.header;

    return typeof header === 'string' ? header : '';
};

/**
 * Tampilan kartu untuk layar ponsel: memakai definisi kolom yang sama dengan tabel (DRY). Kolom pertama menjadi
 * judul kartu, kolom lain menjadi pasangan label–nilai, dan kolom `actions` diletakkan di dasar kartu.
 */
export function DataTableCards<T>({ rows }: { rows: Row<T>[] }) {
    return (
        <ul className="space-y-3">
            {rows.map((row) => {
                const cells = row.getVisibleCells();
                const [title, ...details] = cells.filter((cell) => !isActions(cell));
                const actions = cells.find(isActions);

                return (
                    <li key={row.id} className="space-y-3 rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs">
                        {title && <div className="text-sm font-semibold text-slate-900">{flexRender(title.column.columnDef.cell, title.getContext())}</div>}
                        <dl className="space-y-1.5">
                            {details.map((cell) => (
                                <div key={cell.id} className="flex items-start justify-between gap-3 text-sm">
                                    {labelOf(cell) && <dt className="shrink-0 text-slate-500">{labelOf(cell)}</dt>}
                                    <dd className="min-w-0 text-right text-slate-800">{flexRender(cell.column.columnDef.cell, cell.getContext())}</dd>
                                </div>
                            ))}
                        </dl>
                        {actions && <div className="border-t pt-3">{flexRender(actions.column.columnDef.cell, actions.getContext())}</div>}
                    </li>
                );
            })}
        </ul>
    );
}
