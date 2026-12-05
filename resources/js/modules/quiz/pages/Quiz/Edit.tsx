import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { QuizForm } from '../../components/quiz-form';
import type { Quiz } from '../../types';

export default function Edit({ item, classes, modules }: EditProps<Quiz, { classes: (Option & { course_id: string })[]; modules: (Option & { course_id: string })[] }>) {
    return (
        <AppLayout title="Ubah Quiz" breadcrumbs={[{ label: 'Quizzes' }, { label: 'Quiz', href: '/admin/quizzes' }, { label: item.title }]}>
            <QuizForm item={item} classes={classes} modules={modules} />
        </AppLayout>
    );
}
