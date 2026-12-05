import type { Option } from '@/types/crud';

export type ItemType = 'modules' | 'lessons' | 'materials';

export interface OutlineLesson {
    id: number;
    title: string;
    is_published: boolean;
    materials_count: number;
}

export interface OutlineModule {
    id: number;
    title: string;
    description: string;
    is_published: boolean;
    lessons: OutlineLesson[];
}

export interface MaterialSummary {
    id: number;
    type: 'rich_text' | 'pdf' | 'video' | 'document' | 'external_link' | 'attachment';
    type_label: string;
    title: string;
    url: string;
    is_published: boolean;
    class_id: string;
    class_name: string | null;
    has_file: boolean;
    original_name: string;
    size_bytes: number | null;
    /** Hanya pada daftar materi lesson: apakah pengguna boleh mengubah materi ini. */
    can_edit?: boolean;
}

export interface MaterialDetail extends MaterialSummary {
    body: string;
    embed_url: string | null;
    lesson_id: number;
    lesson_title: string;
    module_title: string;
    course_id: number;
}

export interface LessonDetail {
    id: number;
    title: string;
    is_published: boolean;
    module_id: number;
    module_title: string;
    course_id: number;
    materials: MaterialSummary[];
}

export interface UploadLimits {
    max_kb: number;
    extensions: Record<string, string[]>;
}

export interface CourseHeader {
    id: number;
    code: string;
    title: string;
    status: string;
    status_label: string;
}

export type TypeOptions = Option[];
