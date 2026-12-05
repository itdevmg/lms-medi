import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { QuestionForm } from '../../components/question-form';
import type { Question } from '../../types';

export default function Edit({ item, courses, types }: EditProps<Question, { courses: Option[]; types: Option[] }>) {
    return (
        <AppLayout title="Ubah Soal" breadcrumbs={[{ label: 'Question Bank' }, { label: 'Soal', href: '/admin/questions' }, { label: 'Ubah' }]}>
            <QuestionForm item={item} courses={courses} types={types} />
        </AppLayout>
    );
}
