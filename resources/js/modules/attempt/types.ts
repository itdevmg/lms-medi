export interface MyQuiz {
    id: number;
    title: string;
    course_title: string;
    class_name: string;
    state: 'upcoming' | 'open' | 'closed';
    available_until: string | null;
    time_limit_min: number | null;
    attempts_used: number;
    max_attempts: number;
    in_progress: boolean;
}

export interface AttemptHistory {
    id: number;
    attempt_no: number;
    status: string;
    status_label: string;
    started_at: string;
    submitted_at: string | null;
    timed_out: boolean;
    score?: { points: number; max: number; passed: boolean } | null;
}

export interface QuizDetail {
    id: number;
    title: string;
    instructions: string;
    course_title: string;
    class_name: string;
    time_limit_min: number | null;
    max_attempts: number;
    passing_score: number;
    available_from: string | null;
    available_until: string | null;
    in_progress_attempt: number | null;
    can_start: boolean;
    blocked_reason: string | null;
    attempts: AttemptHistory[];
}

export interface TakeQuestion {
    id: number;
    type: 'multiple_choice' | 'true_false' | 'short_answer' | 'essay';
    body: string;
    points: number;
    options: { id: number; body: string }[];
}

export interface StoredAnswer {
    option_id: number | null;
    text: string;
}

export interface TakePayload {
    id: number;
    quiz_id: number;
    title: string;
    attempt_no: number;
    remaining_seconds: number | null;
    last_seq: number;
    questions: TakeQuestion[];
    answers: Record<number, StoredAnswer>;
}

export interface ReviewRow {
    id: number;
    user_id: number;
    user_name: string;
    user_email: string;
    attempt_no: number;
    status: string;
    status_label: string;
    started_at: string;
    submitted_at: string | null;
    timed_out: boolean;
    answered: number;
    total: number;
}
