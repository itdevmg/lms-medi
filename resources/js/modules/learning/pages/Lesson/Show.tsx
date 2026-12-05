import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import AppLayout from '@/core/layouts/authenticated-layout';
import { ItemControls } from '../../components/item-controls';
import { PublishedBadge } from '../../components/published-badge';
import type { LessonDetail } from '../../types';

export default function Show({ lesson, can_add_material }: { lesson: LessonDetail; can_manage: boolean; can_add_material: boolean }) {
    return (
        <AppLayout
            title={lesson.title}
            breadcrumbs={[{ label: 'Learning' }, { label: 'Konten', href: `/learning/courses/${lesson.course_id}` }, { label: lesson.title }]}
        >
            <div className="max-w-3xl space-y-4">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-semibold tracking-tight">{lesson.title}</h1>
                        <p className="text-sm text-muted-foreground">{lesson.module_title}</p>
                    </div>
                    {can_add_material && (
                        <Button render={<Link href={`/learning/lessons/${lesson.id}/materials/create`} />}>
                            <Plus data-icon="inline-start" />
                            Tambah Materi
                        </Button>
                    )}
                </div>

                <ul className="divide-y rounded-lg border bg-card">
                    {lesson.materials.map((material) => (
                        <li key={material.id} className="flex min-h-12 items-center justify-between gap-3 px-4 py-1">
                            <Link href={`/learning/materials/${material.id}`} className="flex min-h-11 min-w-0 flex-1 flex-wrap items-center gap-y-1 hover:underline">
                                <span className="truncate text-sm font-medium">{material.title}</span>
                                <span className="ml-2 text-xs text-muted-foreground">{material.type_label}</span>
                                {material.class_name && <span className="ml-2 rounded-md bg-sky-50 px-1.5 py-0.5 text-[11px] font-medium text-sky-700">Lokal · {material.class_name}</span>}
                            </Link>
                            {material.can_edit && (
                                <div className="flex items-center gap-2">
                                    <PublishedBadge published={material.is_published} />
                                    <ItemControls
                                        type="materials"
                                        id={material.id}
                                        label={material.title}
                                        published={material.is_published}
                                        editHref={`/learning/materials/${material.id}/edit`}
                                        deleteDescription="Materi dihapus dari daftar; berkas fisik tetap tersimpan sampai pemilik sistem menyetujui pembersihan."
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                    {lesson.materials.length === 0 && <li className="px-4 py-6 text-center text-sm text-muted-foreground">Belum ada materi.</li>}
                </ul>
            </div>
        </AppLayout>
    );
}
