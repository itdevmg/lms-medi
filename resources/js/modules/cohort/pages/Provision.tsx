import { Link, router } from '@inertiajs/react';
import { CheckCircle2, Circle, UserX } from 'lucide-react';
import { useState } from 'react';
import { SelectField } from '@/core/components/form/select-field';
import { Button } from '@/core/components/ui/button';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';

interface Props {
    cohort: { id: number; name: string; program: string; branch: string; year: number };
    semesters: Option[];
    semester_id: string;
    preview: { members: number; courses: { course: string; class_exists: boolean; has_instructor: boolean }[] } | null;
}

export default function Provision({ cohort, semesters, semester_id, preview }: Props) {
    const [busy, setBusy] = useState(false);

    return (
        <AppLayout title="Daftar ulang" breadcrumbs={[{ label: 'Rombongan', href: '/admin/cohorts' }, { label: cohort.name }]}>
            <div className="max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Daftar ulang: {cohort.name}</h1>
                    <p className="text-sm text-muted-foreground">{cohort.program} · angkatan {cohort.year} · {cohort.branch}</p>
                </div>

                <SelectField label="Semester" value={semester_id} onChange={(v) => router.get(`/admin/cohorts/${cohort.id}/provision`, { semester_id: v }, { preserveState: true })} options={semesters} placeholder="Pilih semester" />

                {preview && (
                    <div className="space-y-3 rounded-lg border bg-card p-4">
                        <p className="text-sm">{preview.members} mahasiswa akan didaftarkan ke {preview.courses.length} matkul paket.</p>
                        {preview.courses.length === 0 && <p className="text-sm text-amber-700">Paket matkul untuk program studi dan semester ini belum ditetapkan admin pusat.</p>}
                        <ul className="divide-y text-sm">
                            {preview.courses.map((c) => (
                                <li key={c.course} className="flex items-center gap-3 py-2">
                                    {c.class_exists ? <CheckCircle2 className="size-4 text-emerald-600" /> : <Circle className="size-4 text-muted-foreground" />}
                                    <span className="flex-1">{c.course}</span>
                                    <span className="text-xs text-muted-foreground">{c.class_exists ? 'class ada' : 'class akan dibuat'}</span>
                                    {c.class_exists && !c.has_instructor && <span className="flex items-center gap-1 text-xs text-amber-700"><UserX className="size-3.5" />tanpa dosen</span>}
                                </li>
                            ))}
                        </ul>
                        <p className="text-xs text-muted-foreground">Aman dijalankan ulang: hanya menambah class dan peserta yang belum ada, tidak pernah mengeluarkan siapa pun. Dosen ditetapkan kemudian di menu Classes.</p>
                        <div className="flex gap-2">
                            <Button disabled={busy || preview.courses.length === 0} onClick={() => { setBusy(true); router.post(`/admin/cohorts/${cohort.id}/provision`, { semester_id }, { onFinish: () => setBusy(false) }); }}>
                                Siapkan & daftarkan
                            </Button>
                            <Button variant="outline" render={<Link href="/admin/cohorts" />}>Kembali</Button>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
