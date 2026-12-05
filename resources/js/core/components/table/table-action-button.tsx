import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/core/components/ui/button';

type Props = {
    icon: ReactNode;
    onClick?: () => void;
    href?: string;
    color?: 'purple' | 'blue' | 'indigo' | 'green' | 'red' | 'gray';
    tooltip?: string;
    children?: ReactNode;
};

const colorStyles = {
    indigo: 'text-indigo-600 bg-indigo-50/90 hover:bg-indigo-100 hover:text-indigo-700 border-indigo-200/80 shadow-2xs',
    blue: 'text-blue-600 bg-blue-50/90 hover:bg-blue-100 hover:text-blue-700 border-blue-200/80 shadow-2xs',
    green: 'text-emerald-600 bg-emerald-50/90 hover:bg-emerald-100 hover:text-emerald-700 border-emerald-200/80 shadow-2xs',
    red: 'text-red-600 bg-red-50/90 hover:bg-red-100 hover:text-red-700 border-red-200/80 shadow-2xs',
    gray: 'text-slate-600 bg-slate-50/90 hover:bg-slate-100 hover:text-slate-800 border-slate-200/80 shadow-2xs',
    purple: 'text-purple-600 bg-purple-50/90 hover:bg-purple-100 hover:text-purple-700 border-purple-200/80 shadow-2xs',
};

export const TableActionButton = ({
    icon,
    onClick,
    href,
    color = 'gray',
    tooltip,
    children,
}: Props) => {
    const className = `size-11 md:h-8 md:w-8 rounded-lg border p-0 shadow-none transition-all duration-150 ${colorStyles[color]}`;

    if (href) {
        return (
            <Button
                size="icon"
                variant="outline"
                title={tooltip}
                className={className}
                render={<Link href={href} aria-label={tooltip} />}
            >
                {children ?? icon}
            </Button>
        );
    }

    return (
        <Button
            size="icon"
            variant="outline"
            onClick={onClick}
            title={tooltip}
            className={className}
        >
            {children ?? icon}
        </Button>
    );
};
