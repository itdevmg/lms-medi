import type { ReactNode } from 'react';

export const FilterShell = ({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) => (
    <div className="flex items-center gap-1.5 sm:gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-sm shadow-2xs transition-colors hover:border-slate-300">
        <span className="text-[11px] font-semibold tracking-wider whitespace-nowrap text-slate-400 uppercase">
            {label}
        </span>
        <div className="h-3.5 w-px bg-slate-200" />
        {children}
    </div>
);

export const FILTER_CONTROL =
    'h-7 border-0 bg-transparent p-0 text-xs sm:text-sm font-medium text-slate-700 shadow-none ring-0 focus:ring-0 cursor-pointer';
