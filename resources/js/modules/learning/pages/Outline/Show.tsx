import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import { DesktopOnly } from '@/core/components/desktop-only';
import AppLayout from '@/core/layouts/authenticated-layout';
import { ItemControls } from '../../components/item-controls';
import { PublishedBadge } from '../../components/published-badge';
import type { CourseHeader, OutlineModule } from '../../types';

interface ShowProps {
    course: CourseHeader;
    modules: OutlineModule[];
    can_manage: boolean;
}

export default function Show({ course, modules, can_manage }: ShowProps) {
    return (
        <AppLayout title={`Konten ${course.code}`} breadcrumbs={[{ label: 'Learning' }, { label: course.code }, { label: 'Konten' }]}>
            <DesktopOnly enabled={can_manage} what="Penyusunan struktur course">
            <div className="max-w-3xl space-y-4">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h1 className="text-lg font-semibold tracking-tight">{course.title}</h1>
                        <p className="text-sm text-muted-foreground">{course.code} · {course.status_label}</p>
                    </div>
                    {can_manage && (
                        <Button render={<Link href={`/learning/courses/${course.id}/modules/create`} />}>
                            <Plus data-icon="inline-start" />
                            Tambah Modul
                        </Button>
                    )}
                </div>

                {modules.length === 0 && <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">Belum ada modul.</p>}

                {modules.map((module) => (
                    <section key={module.id} className="rounded-lg border bg-card">
                        <header className="flex items-center justify-between gap-3 border-b px-4 py-3">
                            <div className="min-w-0">
                                <div className="flex items-center gap-2">
                                    <h2 className="truncate font-medium">{module.title}</h2>
                                    {can_manage && <PublishedBadge published={module.is_published} />}
                                </div>
                                {module.description && <p className="text-sm text-muted-foreground">{module.description}</p>}
                            </div>
                            {can_manage && (
                                <ItemControls
                                    type="modules"
                                    id={module.id}
                                    label={module.title}
                                    published={module.is_published}
                                    editHref={`/learning/modules/${module.id}/edit`}
                                    deleteDescription="Modul hanya dapat dihapus bila sudah tidak memiliki lesson."
                                />
                            )}
                        </header>
                        <ul className="divide-y">
                            {module.lessons.map((lesson) => (
                                <li key={lesson.id} className="flex min-h-12 items-center justify-between gap-3 px-4 py-1">
                                    <Link href={`/learning/lessons/${lesson.id}`} className="flex min-h-11 min-w-0 flex-1 items-center hover:underline">
                                        <span className="truncate text-sm font-medium">{lesson.title}</span>
                                        <span className="ml-2 text-xs text-muted-foreground">{lesson.materials_count} materi</span>
                                    </Link>
                                    {can_manage && (
                                        <div className="flex items-center gap-2">
                                            <PublishedBadge published={lesson.is_published} />
                                            <ItemControls
                                                type="lessons"
                                                id={lesson.id}
                                                label={lesson.title}
                                                published={lesson.is_published}
                                                editHref={`/learning/lessons/${lesson.id}/edit`}
                                                deleteDescription="Lesson hanya dapat dihapus bila sudah tidak memiliki materi."
                                            />
                                        </div>
                                    )}
                                </li>
                            ))}
                            {module.lessons.length === 0 && <li className="px-4 py-3 text-sm text-muted-foreground">Belum ada lesson.</li>}
                        </ul>
                        {can_manage && (
                            <footer className="border-t px-4 py-2">
                                <Button variant="ghost" size="sm" render={<Link href={`/learning/modules/${module.id}/lessons/create`} />}>
                                    <Plus data-icon="inline-start" />
                                    Tambah Lesson
                                </Button>
                            </footer>
                        )}
                    </section>
                ))}
            </div>
            </DesktopOnly>
        </AppLayout>
    );
}
