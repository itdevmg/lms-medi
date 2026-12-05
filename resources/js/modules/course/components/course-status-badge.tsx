import { cn } from 'cn';
import type { Course } from '../types';

/** Satu-satunya pemetaan tampilan status course (warna per status). */
const STYLES: Record<Course['status'], string> = {
    draft: 'bg-muted text-muted-foreground',
    published: 'bg-emerald-50 text-emerald-700',
    archived: 'bg-amber-50 text-amber-700',
};

export function CourseStatusBadge({ status, label }: { status: Course['status']; label: string }) {
    return <span className={cn('rounded-md px-1.5 py-0.5 text-[11px] font-medium', STYLES[status])}>{label}</span>;
}
