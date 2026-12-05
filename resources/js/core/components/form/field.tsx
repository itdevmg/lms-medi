import type { ReactNode } from 'react';
import { Label } from '@/core/components/ui/label';

export interface FieldOption {
    value: string;
    label: string;
}

export function Field({
    label,
    htmlFor,
    error,
    children,
}: {
    label: string;
    htmlFor?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {error && <p className="text-xs font-medium text-destructive">{error}</p>}
        </div>
    );
}
