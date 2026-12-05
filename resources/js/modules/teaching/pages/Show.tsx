import { Link } from '@inertiajs/react';
import { BookOpen, UserCheck } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { usePermission } from '@/core/hooks/use-permission';
import AppLayout from '@/core/layouts/authenticated-layout';
import type { ClassRoom } from '@/modules/class-room/types';

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid grid-cols-3 gap-2 border-b py-2 text-sm last:border-b-0">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="col-span-2 font-medium">{value || '-'}</dd>
        </div>
    );
}

export default function Show({ item }: { item: ClassRoom }) {
    const { can } = usePermission();

    return (
        <AppLayout
            title={item.name}
            breadcrumbs={[{ label: 'Kelas Saya', href: '/teaching/classes' }, { label: item.name }]}
        >
            <div className="max-w-2xl space-y-4">
                <div className="flex items-start justify-between gap-3">
                    <h1 className="text-lg font-semibold tracking-tight">{item.name}</h1>
                    <div className="flex flex-wrap gap-2">
                        {can('enrollment.view') && (
                            <Button variant="outline" render={<Link href={`/admin/enrollments?class_id=${item.id}`} />}>
                                <UserCheck data-icon="inline-start" />
                                Peserta
                            </Button>
                        )}
                        {can('learning.view') && (
                            <Button variant="outline" render={<Link href={`/learning/courses/${item.course_id}`} />}>
                                <BookOpen data-icon="inline-start" />
                                Kelola konten course
                            </Button>
                        )}
                    </div>
                </div>
                <dl className="rounded-lg border bg-card px-4">
                    <Row label="Course" value={item.course_label} />
                    <Row label="Periode" value={item.period_label} />
                    <Row label="Kapasitas" value={item.capacity} />
                    <Row label="Status" value={item.status_label} />
                    <Row label="Instructor" value={item.instructor_names} />
                </dl>
            </div>
        </AppLayout>
    );
}
