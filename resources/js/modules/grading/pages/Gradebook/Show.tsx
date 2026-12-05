import { router, useForm, usePage } from '@inertiajs/react';
import { Eye, EyeOff } from 'lucide-react';
import type { FormEventHandler } from 'react';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';

interface Item { id: number; name: string; source_type: string; weight: number; max_score: number; published: boolean }
interface Row { user_id: number; name: string; email: string; scores: Record<number, number | null>; final: number | null }

export default function Show({ class: cls, book }: { class: { id: number; label: string }; book: { items: Item[]; total_weight: number; rows: Row[] } }) {
    const { can } = usePermission();
    const { errors } = usePage().props as { errors?: Record<string, string> };
    const form = useForm<{ weights: Record<number, string> }>({ weights: Object.fromEntries(book.items.map((i) => [i.id, String(i.weight)])) });
    const total = Object.values(form.data.weights).reduce((sum, w) => sum + (Number(w) || 0), 0);
    const manage = can('grading.manage');

    const save: FormEventHandler = (e) => {
        e.preventDefault();
        form.put(`/admin/gradebook/${cls.id}/weights`, { preserveScroll: true });
    };

    return (
        <AppLayout title="Gradebook" breadcrumbs={[{ label: 'Gradebook', href: '/admin/gradebook' }, { label: cls.label }]}>
            <div className="space-y-6">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">{cls.label}</h1>
                    <p className="text-sm text-muted-foreground">Komponen dibuat otomatis dari tugas dan quiz yang terbit. Nilai baru terlihat peserta setelah komponennya diterbitkan.</p>
                </div>

                {Object.values(errors ?? {})[0] && <p className="text-sm font-medium text-destructive">{Object.values(errors ?? {})[0]}</p>}

                <form onSubmit={save} className="space-y-3 rounded-lg border bg-card p-4">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="font-medium">Komponen & bobot</h2>
                        <span className={`text-sm font-medium ${Math.abs(total - 100) < 0.005 ? 'text-emerald-600' : 'text-amber-600'}`}>Total {total}% {Math.abs(total - 100) < 0.005 ? '' : '(harus 100% untuk menerbitkan)'}</span>
                    </div>
                    {book.items.length === 0 && <p className="text-sm text-muted-foreground">Belum ada tugas atau quiz terbit pada class ini.</p>}
                    <ul className="divide-y">
                        {book.items.map((item) => (
                            <li key={item.id} className="flex flex-wrap items-center gap-3 py-2">
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium">{item.name}</p>
                                    <p className="text-xs text-muted-foreground">{item.source_type === 'quiz' ? 'Quiz' : 'Tugas'} · maks {item.max_score}</p>
                                </div>
                                <div className="flex items-center gap-1.5">
                                    <Input type="number" min={0} max={100} step="0.01" value={form.data.weights[item.id]} onChange={(e) => form.setData('weights', { ...form.data.weights, [item.id]: e.target.value })} disabled={!manage} className="h-9 w-24" aria-label={`Bobot ${item.name}`} />
                                    <span className="text-sm text-muted-foreground">%</span>
                                </div>
                                {manage && (
                                    <Button type="button" size="sm" variant={item.published ? 'default' : 'outline'} onClick={() => router.post(`/admin/gradebook/items/${item.id}/publish`, { published: !item.published }, { preserveScroll: true })}>
                                        {item.published ? <Eye data-icon="inline-start" /> : <EyeOff data-icon="inline-start" />}
                                        {item.published ? 'Terbit' : 'Draf'}
                                    </Button>
                                )}
                            </li>
                        ))}
                    </ul>
                    {manage && book.items.length > 0 && <Button type="submit" disabled={form.processing}>Simpan bobot</Button>}
                </form>

                <div className="overflow-x-auto rounded-lg border bg-card">
                    <table className="w-full min-w-max text-sm">
                        <thead className="border-b bg-muted/50 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Peserta</th>
                                {book.items.map((i) => <th key={i.id} className="px-4 py-3">{i.name}</th>)}
                                <th className="px-4 py-3">Nilai akhir</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {book.rows.map((row) => (
                                <tr key={row.user_id}>
                                    <td className="px-4 py-2"><p className="font-medium">{row.name}</p><p className="text-xs text-muted-foreground">{row.email}</p></td>
                                    {book.items.map((i) => <td key={i.id} className="px-4 py-2 tabular-nums">{row.scores[i.id] ?? '–'}</td>)}
                                    <td className="px-4 py-2 font-semibold tabular-nums">{row.final ?? '–'}</td>
                                </tr>
                            ))}
                            {book.rows.length === 0 && <tr><td colSpan={book.items.length + 2} className="px-4 py-8 text-center text-muted-foreground">Belum ada peserta aktif.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
