import * as React from 'react';
import { Calendar as CalendarIcon, Clock } from 'lucide-react';
import { cn } from 'cn';
import { Calendar } from '@/core/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/core/components/ui/popover';

export interface DateTimePickerProps {
    value?: string;
    onChange: (value: string) => void;
    placeholder?: string;
    className?: string;
    disabled?: boolean;
    error?: boolean;
}

export function DateTimePicker({
    value,
    onChange,
    placeholder = 'Select date and time',
    className,
    disabled = false,
    error = false,
}: DateTimePickerProps) {
    const [open, setOpen] = React.useState(false);

    // Parse YYYY-MM-DDTHH:mm or YYYY-MM-DD HH:mm
    const parseValue = (val?: string) => {
        if (!val) {
            return { date: undefined, hour: '12', minute: '00' };
        }
        const [dPart, tPart] = val.split(/[T ]/);
        let date: Date | undefined = undefined;
        let hour = '12';
        let minute = '00';

        if (dPart) {
            const [y, m, d] = dPart.split('-').map(Number);
            if (y && m && d) {
                date = new Date(y, m - 1, d);
            }
        }
        if (tPart) {
            const [h, min] = tPart.split(':');
            if (h !== undefined) hour = h.padStart(2, '0');
            if (min !== undefined) minute = min.padStart(2, '0');
        }

        return { date, hour, minute };
    };

    const { date: selectedDate, hour: selectedHour, minute: selectedMinute } =
        React.useMemo(() => parseValue(value), [value]);

    const formatOutput = (d: Date, h: string, m: string): string => {
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const hour = h.padStart(2, '0');
        const min = m.padStart(2, '0');
        return `${year}-${month}-${day}T${hour}:${min}`;
    };

    const handleSelectDate = (newDate: Date | undefined) => {
        if (!newDate) return;
        const result = formatOutput(newDate, selectedHour, selectedMinute);
        onChange(result);
    };

    const handleTimeChange = (newHour: string, newMin: string) => {
        const baseDate = selectedDate ?? new Date();
        const result = formatOutput(baseDate, newHour, newMin);
        onChange(result);
    };

    const handleNow = () => {
        const now = new Date();
        const hour = String(now.getHours()).padStart(2, '0');
        const min = String(now.getMinutes()).padStart(2, '0');
        const result = formatOutput(now, hour, min);
        onChange(result);
        setOpen(false);
    };

    // Formatted display text (e.g. "23/10/2026 16:40")
    const formattedDisplay = React.useMemo(() => {
        if (!selectedDate) return '';
        const day = String(selectedDate.getDate()).padStart(2, '0');
        const month = String(selectedDate.getMonth() + 1).padStart(2, '0');
        const year = selectedDate.getFullYear();
        return `${day}/${month}/${year} ${selectedHour}:${selectedMinute}`;
    }, [selectedDate, selectedHour, selectedMinute]);

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                render={
                    <button
                        type="button"
                        disabled={disabled}
                        className={cn(
                            'flex h-10 w-full items-center justify-between rounded-md border bg-white px-3.5 py-2 text-sm text-slate-800 shadow-2xs transition-colors hover:bg-slate-50/80 focus:border-slate-400 focus:ring-1 focus:ring-slate-300 focus:outline-hidden cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 dark:focus:border-slate-600 dark:focus:ring-slate-700',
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
                        <CalendarIcon className="size-4 shrink-0 text-slate-400" />
                    </button>
                }
            />
            <PopoverContent
                align="start"
                sideOffset={6}
                className="w-auto p-0 rounded-xl border border-slate-200/90 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900 overflow-hidden"
            >
                <Calendar
                    mode="single"
                    selected={selectedDate}
                    onSelect={handleSelectDate}
                    className="p-3"
                />
                <div className="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-4 py-2.5 gap-2 dark:border-slate-800 dark:bg-slate-950/40">
                    <div className="flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <Clock className="size-3.5 text-slate-400" />
                        <span>Time:</span>
                    </div>

                    <div className="flex items-center gap-1">
                        <select
                            value={selectedHour}
                            onChange={(e) =>
                                handleTimeChange(e.target.value, selectedMinute)
                            }
                            className="h-7.5 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-semibold text-slate-800 shadow-2xs focus:border-slate-400 focus:ring-1 focus:ring-slate-300 focus:outline-hidden cursor-pointer dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:focus:border-slate-600"
                        >
                            {Array.from({ length: 24 }).map((_, i) => {
                                const val = String(i).padStart(2, '0');
                                return (
                                    <option key={val} value={val}>
                                        {val}
                                    </option>
                                );
                            })}
                        </select>
                        <span className="text-slate-400 font-bold">:</span>
                        <select
                            value={selectedMinute}
                            onChange={(e) =>
                                handleTimeChange(selectedHour, e.target.value)
                            }
                            className="h-7.5 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-semibold text-slate-800 shadow-2xs focus:border-slate-400 focus:ring-1 focus:ring-slate-300 focus:outline-hidden cursor-pointer dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:focus:border-slate-600"
                        >
                            {Array.from({ length: 60 }).map((_, i) => {
                                const val = String(i).padStart(2, '0');
                                return (
                                    <option key={val} value={val}>
                                        {val}
                                    </option>
                                );
                            })}
                        </select>
                    </div>

                    <button
                        type="button"
                        onClick={handleNow}
                        className="text-[11px] font-semibold text-corporate-700 hover:text-corporate-800 dark:text-corporate-400 dark:hover:text-corporate-300 cursor-pointer ml-auto hover:underline"
                    >
                        Now
                    </button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
