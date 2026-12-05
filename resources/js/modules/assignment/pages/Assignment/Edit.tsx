import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { AssignmentForm } from '../../components/assignment-form';
import type { Assignment } from '../../types';

export default function Edit({ item, classes, modules, policies }: EditProps<Assignment, { classes: (Option & { course_id: string })[]; modules: (Option & { course_id: string })[]; policies: Option[] }>) {
    return (
        <AppLayout title="Ubah Assignment" breadcrumbs={[{ label: 'Assignments' }, { label: 'Assignment', href: '/admin/assignments' }, { label: item.title }]}>
            <AssignmentForm item={item} classes={classes} modules={modules} policies={policies} />
        </AppLayout>
    );
}
