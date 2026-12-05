import * as React from 'react';
import { ChevronDown, ChevronLeft, ChevronRight } from 'lucide-react';
import {
    DayPicker,
    getDefaultClassNames,
} from 'react-day-picker';
import { cn } from 'cn';
import { buttonVariants } from '@/core/components/ui/button';

export type CalendarProps = React.ComponentProps<typeof DayPicker> & {
    buttonVariant?: 'default' | 'outline' | 'secondary' | 'ghost';
};

function Calendar({
    className,
    classNames,
    showOutsideDays = true,
    captionLayout = 'label',
    buttonVariant = 'ghost',
    components,
    ...props
}: CalendarProps) {
    const defaultClassNames = getDefaultClassNames();

    return (
        <DayPicker
            showOutsideDays={showOutsideDays}
            className={cn('p-3', className)}
            classNames={{
                root: cn('w-fit', defaultClassNames.root),
                months: cn(
                    'flex flex-col sm:flex-row gap-4 relative',
                    defaultClassNames.months,
                ),
                month: cn('flex flex-col gap-3', defaultClassNames.month),
                nav: cn(
                    'flex items-center gap-1 w-full justify-between absolute top-0 inset-x-0 z-10 px-1',
                    defaultClassNames.nav,
                ),
                button_previous: cn(
                    buttonVariants({ variant: 'outline', size: 'icon-sm' }),
                    'size-7 p-0 text-slate-600 hover:text-slate-900 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg shadow-2xs cursor-pointer',
                    defaultClassNames.button_previous,
                ),
                button_next: cn(
                    buttonVariants({ variant: 'outline', size: 'icon-sm' }),
                    'size-7 p-0 text-slate-600 hover:text-slate-900 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg shadow-2xs cursor-pointer',
                    defaultClassNames.button_next,
                ),
                month_caption: cn(
                    'flex h-7 w-full items-center justify-center text-sm font-semibold text-slate-800',
                    defaultClassNames.month_caption,
                ),
                caption_label: cn(
                    'text-sm font-semibold text-slate-900 select-none',
                    defaultClassNames.caption_label,
                ),
                month_grid: cn(
                    'w-full border-collapse mt-2',
                    defaultClassNames.month_grid,
                ),
                weekdays: cn(
                    'flex justify-between border-b border-slate-100 pb-1 mb-1',
                    defaultClassNames.weekdays,
                ),
                weekday: cn(
                    'w-8 text-center text-[11px] font-medium text-slate-400 select-none',
                    defaultClassNames.weekday,
                ),
                week: cn(
                    'flex w-full mt-1 justify-between',
                    defaultClassNames.week,
                ),
                day: cn(
                    'relative p-0 text-center text-xs focus-within:relative focus-within:z-20',
                    defaultClassNames.day,
                ),
                day_button: cn(
                    'size-8 rounded-lg text-xs font-semibold text-slate-900 transition-colors hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center cursor-pointer dark:text-slate-100 dark:hover:bg-slate-800 dark:hover:text-slate-100',
                    defaultClassNames.day_button,
                ),
                selected: cn(
                    '[&>button]:!bg-corporate-700 [&>button]:!text-white [&>button]:font-semibold [&>button]:hover:!bg-corporate-800 [&>button]:shadow-xs rounded-lg dark:[&>button]:!bg-corporate-600 dark:[&>button]:!text-white dark:[&>button]:hover:!bg-corporate-700',
                    defaultClassNames.selected,
                ),
                today: cn(
                    '[&:not([data-selected])>button]:bg-corporate-50 [&:not([data-selected])>button]:text-corporate-700 [&:not([data-selected])>button]:font-bold rounded-lg dark:[&:not([data-selected])>button]:bg-slate-800 dark:[&:not([data-selected])>button]:text-corporate-400',
                    defaultClassNames.today,
                ),
                outside: cn(
                    'text-slate-300 opacity-50',
                    defaultClassNames.outside,
                ),
                disabled: cn(
                    'text-slate-300 opacity-40 cursor-not-allowed',
                    defaultClassNames.disabled,
                ),
                hidden: cn('invisible', defaultClassNames.hidden),
                ...classNames,
            }}
            components={{
                Chevron: ({
                    orientation,
                    className: chevronClass,
                    ...chevProps
                }) => {
                    if (orientation === 'left') {
                        return (
                            <ChevronLeft
                                className={cn('size-4', chevronClass)}
                                {...chevProps}
                            />
                        );
                    }
                    if (orientation === 'right') {
                        return (
                            <ChevronRight
                                className={cn('size-4', chevronClass)}
                                {...chevProps}
                            />
                        );
                    }
                    return (
                        <ChevronDown
                            className={cn('size-4', chevronClass)}
                            {...chevProps}
                        />
                    );
                },
                ...components,
            }}
            {...props}
        />
    );
}

export { Calendar };
