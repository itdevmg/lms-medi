import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { AssignmentForm } from '../../components/assignment-form';

type WithCourse = Option & { course_id: string };

export default function Create({ classes, modules, policies }: { classes: WithCourse[]; modules: WithCourse[]; policies: Option[] }) {
    return (
        <AppLayout title="Tambah Assignment" breadcrumbs={[{ label: 'Assignments' }, { label: 'Assignment', href: '/admin/assignments' }, { label: 'Tambah' }]}>
            <AssignmentForm classes={classes} modules={modules} policies={policies} />
        </AppLayout>
    );
}
