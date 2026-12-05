import React, { useMemo } from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import { FILTER_CONTROL, FilterShell } from './filter-shell';

export type SelectOption = { value: string; label: string };

type Props = {
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: SelectOption[];
    allLabel: string;
    width?: string;
    hideAll?: boolean;
};

export const FilterSelect = ({
    label,
    value,
    onChange,
    options,
    allLabel,
    width = 'w-36',
    hideAll = false,
}: Props) => {
    const selectItems = useMemo(() => {
        const list: SelectOption[] = [];
        if (!hideAll) {
            list.push({ value: 'all', label: allLabel });
        }
        list.push(...options);
        return list;
    }, [hideAll, allLabel, options]);

    return (
        <FilterShell label={label}>
            <Select
                value={value}
                onValueChange={(val) => onChange(String(val ?? ''))}
                items={selectItems}
            >
                <SelectTrigger className={`${FILTER_CONTROL} ${width}`}>
                    <SelectValue>
                        {(val: string | null) => {
                            if (!val || val === 'all') {
                                return allLabel;
                            }
                            const match = options.find(
                                (item) => String(item.value) === String(val),
                            );
                            return match ? match.label : val;
                        }}
                    </SelectValue>
                </SelectTrigger>
                <SelectContent className="rounded-lg p-1 shadow-lg">
                    {!hideAll && (
                        <SelectItem value="all" className="rounded-md text-sm">
                            {allLabel}
                        </SelectItem>
                    )}
                    {options.map((item) => (
                        <SelectItem
                            key={item.value}
                            value={item.value}
                            className="rounded-md text-sm"
                        >
                            {item.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </FilterShell>
    );
};
