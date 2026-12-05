import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { QuizForm } from '../../components/quiz-form';

type WithCourse = Option & { course_id: string };

export default function Create({ classes, modules }: { classes: WithCourse[]; modules: WithCourse[] }) {
    return (
        <AppLayout title="Tambah Quiz" breadcrumbs={[{ label: 'Quizzes' }, { label: 'Quiz', href: '/admin/quizzes' }, { label: 'Tambah' }]}>
            <QuizForm classes={classes} modules={modules} />
        </AppLayout>
    );
}
