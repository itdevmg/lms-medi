import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { EnrollmentForm } from '../components/enrollment-form';

export default function Create({ classes, class_id }: { classes: Option[]; class_id: string }) {
    return (
        <AppLayout
            title="Daftarkan Peserta"
            breadcrumbs={[{ label: 'Enrollments' }, { label: 'Peserta', href: '/admin/enrollments' }, { label: 'Daftarkan' }]}
        >
            <EnrollmentForm classes={classes} classId={class_id} />
        </AppLayout>
    );
}
