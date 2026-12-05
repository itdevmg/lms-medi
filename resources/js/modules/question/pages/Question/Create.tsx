import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { QuestionForm } from '../../components/question-form';

export default function Create({ courses, types }: { courses: Option[]; types: Option[] }) {
    return (
        <AppLayout title="Tambah Soal" breadcrumbs={[{ label: 'Question Bank' }, { label: 'Soal', href: '/admin/questions' }, { label: 'Tambah' }]}>
            <QuestionForm courses={courses} types={types} />
        </AppLayout>
    );
}
