export interface QuestionOptionRow {
    body: string;
    is_correct: boolean;
}

export interface Question {
    id: number;
    course_id: string;
    course_label: string;
    type: string;
    type_label: string;
    body: string;
    points: string;
    options: QuestionOptionRow[];
    tf_correct: string;
    locked: boolean;
}
