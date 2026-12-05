import AppLayout from '@/core/layouts/authenticated-layout';
import { AssignmentPanel } from '../../components/assignment-panel';
import type { AssignmentDetail } from '../../types';

/** Halaman tugas mandiri (tautan langsung). Dari pemutar course, panel yang sama tampil di dalam halaman materi. */
export default function Show({ assignment: a }: { assignment: AssignmentDetail }) {
    return (
        <AppLayout title={a.title} breadcrumbs={[{ label: 'Tugas Saya', href: '/my/assignments' }, { label: a.title }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div className="space-y-1">
                    <h1 className="text-lg font-semibold tracking-tight">{a.title}</h1>
                    <p className="text-sm text-muted-foreground">{a.course_title} · {a.class_name}</p>
                </div>
                <AssignmentPanel assignment={a} />
            </div>
        </AppLayout>
    );
}
