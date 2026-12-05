import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { MaterialForm } from '../../components/material-form';
import type { UploadLimits } from '../../types';

interface CreateProps {
    lesson_id: number;
    types: Option[];
    limits: UploadLimits;
    classes: Option[];
    can_core: boolean;
}

export default function Create({ lesson_id, types, limits, classes, can_core }: CreateProps) {
    return (
        <AppLayout
            title="Tambah Materi"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Lesson', href: `/learning/lessons/${lesson_id}` }, { label: 'Tambah Materi' }]}
        >
            <MaterialForm lessonId={lesson_id} types={types} limits={limits} classes={classes} canCore={can_core} />
        </AppLayout>
    );
}
