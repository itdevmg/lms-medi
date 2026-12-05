import { Link } from '@inertiajs/react';
import { ChevronRight, NotebookPen } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';

export default function Index({ classes }: { classes: Option[] }) {
    return (
        <AppLayout title="Gradebook" breadcrumbs={[{ label: 'Gradebook' }]}>
            <div className="max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Gradebook</h1>
                    <p className="text-sm text-muted-foreground">Pilih class untuk mengatur bobot, menerbitkan nilai, dan melihat nilai peserta.</p>
                </div>
                {classes.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada class yang Anda kelola.</p>
                ) : (
                    <ul className="grid gap-2">
                        {classes.map((c) => (
                            <li key={c.value}>
                                <Link href={`/admin/gradebook/${c.value}`} className="flex min-h-14 items-center gap-3 rounded-lg border bg-card px-4 hover:bg-accent/40">
                                    <NotebookPen className="size-5 text-muted-foreground" />
                                    <span className="flex-1 text-sm font-medium">{c.label}</span>
                                    <ChevronRight className="size-4 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </AppLayout>
    );
}
