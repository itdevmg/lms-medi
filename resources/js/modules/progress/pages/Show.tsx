import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/core/components/table/data-table';
import AppLayout from '@/core/layouts/authenticated-layout';
import { formatDateTime } from '@/lib/format';
import { ProgressBar } from '@/modules/learner/components/progress-bar';

interface Row { user_id: number; name: string; email: string; done: number; total: number; percent: number; status: string; status_label: string; last_activity: string | null }
interface Props { class: { id: number; label: string }; summary: { participants: number; completed: number; average: number; total_items: number }; rows: Row[] }

const STATUS_STYLE: Record<string, string> = { completed: 'bg-emerald-50 text-emerald-700', in_progress: 'bg-blue-50 text-blue-700', not_started: 'bg-muted text-muted-foreground' };

export default function Show({ class: cls, summary, rows }: Props) {
    const columns: ColumnDef<Row, unknown>[] = [
        { id: 'participant', header: 'Peserta', cell: ({ row }) => <div><p className="font-medium">{row.original.name}</p><p className="text-xs text-muted-foreground">{row.original.email}</p></div> },
        { id: 'progress', header: 'Progress', cell: ({ row }) => <div className="w-40"><ProgressBar percent={row.original.percent} label={`${row.original.done}/${row.original.total} (${row.original.percent}%)`} /></div> },
        { id: 'status', header: 'Status', cell: ({ row }) => <span className={`rounded-md px-1.5 py-0.5 text-[11px] font-medium ${STATUS_STYLE[row.original.status]}`}>{row.original.status_label}</span> },
        { id: 'last', header: 'Aktivitas terakhir', cell: ({ row }) => (row.original.last_activity ? formatDateTime(row.original.last_activity.replace(' ', 'T') + '+08:00') : '–') },
    ];
    const data = { data: rows, current_page: 1, last_page: 1, per_page: rows.length || 1, total: rows.length, from: rows.length ? 1 : 0, to: rows.length, links: [] } as never;

    return (
        <AppLayout title="Progress" breadcrumbs={[{ label: 'Progress', href: '/admin/progress' }, { label: cls.label }]}>
            <div className="space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{cls.label}</h1>
                    <p className="text-sm text-muted-foreground">Penyelesaian dihitung dari {summary.total_items} item (materi dan quiz terbit) per peserta.</p>
                </div>
                <div className="grid grid-cols-3 gap-3">
                    {[['Peserta', summary.participants], ['Selesai', summary.completed], ['Rata-rata', `${summary.average}%`]].map(([label, value]) => (
                        <div key={label} className="rounded-lg border bg-card p-4"><p className="text-xs text-muted-foreground">{label}</p><p className="text-xl font-semibold">{value}</p></div>
                    ))}
                </div>
                <DataTable columns={columns} data={data} emptyTitle="Belum ada peserta" emptyDescription="Peserta aktif akan muncul di sini." />
            </div>
        </AppLayout>
    );
}
