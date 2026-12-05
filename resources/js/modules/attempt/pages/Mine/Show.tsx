import AppLayout from '@/core/layouts/authenticated-layout';
import { QuizPanel } from '../../components/quiz-panel';
import type { QuizDetail } from '../../types';

/** Halaman quiz mandiri (tautan langsung). Dari pemutar course, panel yang sama tampil di dalam halaman materi. */
export default function Show({ quiz }: { quiz: QuizDetail }) {
    return (
        <AppLayout title={quiz.title} breadcrumbs={[{ label: 'Quiz Saya', href: '/my/quizzes' }, { label: quiz.title }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div className="space-y-1">
                    <h1 className="text-lg font-semibold tracking-tight">{quiz.title}</h1>
                    <p className="text-sm text-muted-foreground">{quiz.course_title} · {quiz.class_name}</p>
                </div>
                <QuizPanel quiz={quiz} />
            </div>
        </AppLayout>
    );
}
