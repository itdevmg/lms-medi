import { Link, usePage } from '@inertiajs/react';
import { cn } from 'cn';
import { usePermission } from '@/core/hooks/use-permission';

export interface TabItem {
    label: string;
    href: string;
    /** Tab hanya tampil bagi pemegang izin ini (penegakan sebenarnya tetap di server). */
    permission?: string;
}

const pathOf = (url: string): string => url.split('?')[0].replace(/\/$/, '');

/** Navigasi antar-halaman dalam satu modul (tab berupa tautan, bukan state lokal). */
export function SectionTabs({ tabs }: { tabs: TabItem[] }) {
    const current = pathOf(usePage().url);
    const { can } = usePermission();
    const visible = tabs.filter((tab) => !tab.permission || can(tab.permission));

    return (
        <nav aria-label="Bagian modul" className="flex flex-wrap gap-1 border-b">
            {visible.map((tab) => {
                const active = current === tab.href || current.startsWith(`${tab.href}/`);

                return (
                    <Link
                        key={tab.href}
                        href={tab.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {tab.label}
                    </Link>
                );
            })}
        </nav>
    );
}
