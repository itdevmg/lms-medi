import * as React from 'react';
import { Calendar as CalendarIcon, X } from 'lucide-react';
import { cn } from 'cn';
import { Calendar } from '@/core/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/core/components/ui/popover';

export interface DatePickerProps {
    value?: string; // YYYY-MM-DD
    onChange: (value: string) => void;
    placeholder?: string;
    className?: string;
    disabled?: boolean;
    error?: boolean;
    clearable?: boolean;
}

export function DatePicker({
    value,
    onChange,
    placeholder = 'Pick a date',
    className,
    disabled = false,
    error = false,
    clearable = true,
}: DatePickerProps) {
    const [open, setOpen] = React.useState(false);

    const selectedDate = React.useMemo(() => {
        if (!value) return undefined;
        const [y, m, d] = value.split('-').map(Number);
        if (y && m && d) {
            return new Date(y, m - 1, d);
        }
        return undefined;
    }, [value]);

    const handleSelectDate = (date: Date | undefined) => {
        if (!date) return;
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        onChange(`${y}-${m}-${d}`);
        setOpen(false);
    };

    const handleClear = (e: React.MouseEvent) => {
        e.stopPropagation();
        onChange('');
    };

    const formattedDisplay = React.useMemo(() => {
        if (!selectedDate) return '';
        const day = String(selectedDate.getDate()).padStart(2, '0');
        const month = String(selectedDate.getMonth() + 1).padStart(2, '0');
        const year = selectedDate.getFullYear();
        return `${day}/${month}/${year}`;
    }, [selectedDate]);

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                render={
                    <button
                        type="button"
                        disabled={disabled}
                        className={cn(
                            'flex h-9 w-full items-center justify-between rounded-md border bg-white px-3 py-2 text-xs text-slate-800 shadow-2xs transition-colors hover:bg-slate-50/80 focus:border-slate-400 focus:ring-1 focus:ring-slate-300 focus:outline-hidden cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-slate-600 dark:focus:ring-slate-700',
                            error
                                ? 'border-red-300 ring-1 ring-red-200 dark:border-red-800'
                                : 'border-slate-200',
                            !value && 'text-slate-400 dark:text-slate-500',
                            className,
                        )}
                    >
                        <span className="truncate font-medium">
                            {formattedDisplay || placeholder}
                        </span>
                        <div className="flex items-center gap-1.5 shrink-0 text-slate-400">
                            {clearable && value && (
                                <span
                                    role="button"
                                    tabIndex={0}
                                    onClick={handleClear}
                                    className="rounded p-0.5 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 cursor-pointer"
                                    title="Clear date"
                                >
                                    <X className="size-3.5" />
                                </span>
                            )}
                            <CalendarIcon className="size-3.5" />
                        </div>
                    </button>
                }
            />
            <PopoverContent
                align="start"
                sideOffset={4}
                className="w-auto p-0 rounded-xl border border-slate-200/90 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900 overflow-hidden"
            >
                <Calendar
                    mode="single"
                    selected={selectedDate}
                    onSelect={handleSelectDate}
                    className="p-3"
                />
            </PopoverContent>
        </Popover>
    );
}
