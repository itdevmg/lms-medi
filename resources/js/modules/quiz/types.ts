import type { RemoteOption } from '@/core/hooks/use-remote-options';

export interface Quiz {
    id: number;
    class_id: string;
    class_label: string;
    course_module_id: string;
    title: string;
    instructions: string;
    time_limit_min: string;
    max_attempts: string;
    passing_score: string;
    available_from: string;
    available_until: string;
    shuffle_questions: string;
    shuffle_options: string;
    questions_per_attempt: string;
    is_published: string;
    question_count: number;
    questions: RemoteOption[];
}
