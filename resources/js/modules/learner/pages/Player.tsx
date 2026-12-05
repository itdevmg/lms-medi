import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, ChevronLeft, ChevronRight, ClipboardList, ListChecks, Menu } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/core/components/ui/button';
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/core/components/ui/sheet';
import { MaterialViewer } from '@/modules/learning/components/material-viewer';
import type { MaterialDetail } from '@/modules/learning/types';
import { AssignmentPanel } from '@/modules/submission/components/assignment-panel';
import type { AssignmentDetail } from '@/modules/submission/types';
import { QuizPanel } from '@/modules/attempt/components/quiz-panel';
import type { QuizDetail } from '@/modules/attempt/types';
import { CourseOutline } from '../components/course-outline';
import { ProgressBar } from '../components/progress-bar';
import type { PlayerCurrent, PlayerWeek, Progress } from '../types';

interface PlayerProps {
    class: { id: number; name: string; course_title: string };
    weeks: PlayerWeek[];
    progress: Progress;
    current: PlayerCurrent | null;
    material: MaterialDetail | null;
    quiz: QuizDetail | null;
    assignment: AssignmentDetail | null;
}

/** Pemutar course: daftar isi per week di kiri (laci di ponsel), konten di kanan, tombol Sebelumnya/Selesai & Lanjut. */
export default function Player({ class: cls, weeks, progress, current, material, quiz, assignment }: PlayerProps) {
    const warning = (usePage().props as { flash?: { warning?: string | null } }).flash?.warning;
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const item = weeks.flatMap((w) => w.items).find((i) => i.key === current?.key);
    const week = weeks.find((w) => w.items.some((i) => i.key === current?.key));
    const go = (key: string | null) => (key ? `/my/classes/${cls.id}?item=${key}` : `/my/courses`);

    const outline = <CourseOutline classId={cls.id} weeks={weeks} currentKey={current?.key ?? null} onNavigate={() => setOpen(false)} />;

    const nextItem = weeks.flatMap((w) => w.items).find((i) => i.key === current?.next);
    const nextLocked = !!nextItem?.locked && (item?.kind !== 'material' || !!item?.done);

    const next = () => {
        if (item?.kind === 'material' && !item.done) {
            setBusy(true);
            router.post(`/my/classes/${cls.id}/materials/${item.id}/complete`, { next: current?.next ?? '' }, { onFinish: () => setBusy(false) });
        } else {
            router.get(go(current?.next ?? null));
        }
    };

    return (
        <div className="flex min-h-svh flex-col bg-muted/30">
            <Head title={cls.course_title} />

            <header className="sticky top-0 z-20 border-b bg-background/95 backdrop-blur-xs">
                <div className="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2">
                    <Link href="/my/courses" aria-label="Kembali ke Course Saya" className="flex size-11 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent">
                        <ArrowLeft className="size-5" />
                    </Link>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-semibold">{cls.course_title}</p>
                        <p className="truncate text-xs text-muted-foreground">{cls.name}</p>
                    </div>
                    <div className="hidden w-56 sm:block">
                        <ProgressBar percent={progress.percent} label={`${progress.status === 'completed' ? 'Selesai' : `Selesai ${progress.percent}%`} (${progress.done}/${progress.total})${progress.new_items > 0 ? ` · ${progress.new_items} item baru` : ''}`} />
                    </div>
                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger render={<Button variant="outline" className="h-11 lg:hidden" />}>
                            <Menu data-icon="inline-start" />
                            Isi
                        </SheetTrigger>
                        <SheetContent side="left" className="w-[88%] overflow-y-auto p-4 sm:max-w-sm">
                            <SheetTitle>Daftar isi</SheetTitle>
                            <ProgressBar percent={progress.percent} label={`Selesai ${progress.percent}%`} />
                            {outline}
                        </SheetContent>
                    </Sheet>
                </div>
                <div className="px-4 pb-2 sm:hidden">
                    <ProgressBar percent={progress.percent} label={`Selesai ${progress.percent}% (${progress.done}/${progress.total})`} />
                </div>
            </header>

            {warning && <p role="alert" className="border-b border-amber-200 bg-amber-50 px-4 py-2 text-center text-sm text-amber-800">{warning}</p>}

            <div className="mx-auto flex w-full max-w-7xl flex-1 gap-6 p-4 pb-28 lg:pb-8">
                <aside className="sticky top-24 hidden max-h-[calc(100svh-7rem)] w-80 shrink-0 overflow-y-auto lg:block">{outline}</aside>

                <main className="min-w-0 flex-1 space-y-4">
                    {!item ? (
                        <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">Belum ada materi yang diterbitkan untuk course ini.</p>
                    ) : (
                        <>
                            <div className="space-y-1">
                                <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">{week?.number ? `Week ${week.number} · ${week.title}` : week?.title}</p>
                                <h1 className="text-xl font-semibold tracking-tight">{item.title}</h1>
                            </div>

                            {item.kind === 'material' && material && (
                                <div className="rounded-xl border bg-card p-4 sm:p-6">
                                    <MaterialViewer material={material} />
                                </div>
                            )}

                            {item.kind === 'assignment' && assignment && (
                                <div className="space-y-3">
                                    <p className="flex items-center gap-2 text-sm text-muted-foreground"><ClipboardList className="size-4 text-primary" />Tugas {week?.number ? `Week ${week.number}` : 'course'} (opsional bagi kelas ini bila tidak ditetapkan dosen). {item.done ? 'Sudah dikumpulkan.' : item.group ?? ''}</p>
                                    <AssignmentPanel assignment={assignment} />
                                </div>
                            )}

                            {item.kind === 'quiz' && quiz && (
                                <div className="space-y-3">
                                    <p className="flex items-center gap-2 text-sm text-muted-foreground"><ListChecks className="size-4 text-primary" />Quiz penutup {week?.number ? `Week ${week.number}` : 'course'}. {item.done ? 'Anda sudah lulus.' : 'Kerjakan setelah mempelajari materi di atas.'}</p>
                                    <QuizPanel quiz={quiz} />
                                </div>
                            )}
                        </>
                    )}
                </main>
            </div>

            {item && (
                <footer className="fixed inset-x-0 bottom-0 z-20 border-t bg-background/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur-xs">
                    <div className="mx-auto flex max-w-7xl gap-3 lg:pl-[21rem]">
                        <Button variant="outline" className="h-12 flex-1 sm:flex-none sm:px-6" disabled={!current?.prev} render={<Link href={go(current?.prev ?? null)} />}>
                            <ChevronLeft data-icon="inline-start" />
                            Sebelumnya
                        </Button>
                        <Button className="h-12 flex-1 sm:flex-none sm:px-8" disabled={busy || nextLocked} title={nextLocked ? (nextItem?.lock_reason ?? undefined) : undefined} onClick={next}>
                            {current?.next ? (item.kind === 'material' && !item.done ? 'Selesai & Lanjut' : 'Berikutnya') : item.kind === 'material' && !item.done ? 'Selesai' : 'Kembali ke Course'}
                            <ChevronRight data-icon="inline-end" />
                        </Button>
                    </div>
                </footer>
            )}
        </div>
    );
}
