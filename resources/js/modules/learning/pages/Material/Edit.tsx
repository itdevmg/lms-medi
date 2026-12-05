import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { MaterialForm } from '../../components/material-form';
import type { MaterialDetail, UploadLimits } from '../../types';

interface EditProps {
    material: MaterialDetail;
    types: Option[];
    limits: UploadLimits;
}

export default function Edit({ material, types, limits }: EditProps) {
    return (
        <AppLayout
            title="Ubah Materi"
            breadcrumbs={[{ label: 'Learning' }, { label: 'Lesson', href: `/learning/lessons/${material.lesson_id}` }, { label: 'Ubah Materi' }]}
        >
            <MaterialForm lessonId={material.lesson_id} types={types} limits={limits} material={material} />
        </AppLayout>
    );
}
