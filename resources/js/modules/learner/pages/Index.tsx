import { Link } from '@inertiajs/react';
import { BookOpen, ChevronRight, Lock, MapPin } from 'lucide-react';
import AppLayout from '@/core/layouts/authenticated-layout';
import { EnrollmentStatusBadge } from '@/lib/enrollment-status';
import { formatDate } from '@/lib/format';
import { ProgressBar } from '../components/progress-bar';
import type { MyCourse } from '../types';

function CourseCard({ course }: { course: MyCourse }) {
    const body = (
        <div className="flex min-h-16 items-center gap-3 p-4">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <BookOpen className="size-5" />
            </span>
            <div className="min-w-0 flex-1 space-y-1">
                <p className="truncate font-medium">{course.course_title}</p>
                <p className="flex items-center gap-1 truncate text-xs text-muted-foreground">
                    {course.class_name}
                    {course.branch_name && (
                        <>
                            <MapPin className="size-3" />
                            {course.branch_name}
                        </>
                    )}
                </p>
                <EnrollmentStatusBadge status={course.status} label={course.status_label} />
                {course.locked && course.opens_on && (
                    <p className="flex items-center gap-1 text-xs font-medium text-amber-700">
                        <Lock className="size-3.5" />
                        Terkunci — terbuka {formatDate(course.opens_on)}
                    </p>
                )}
                {course.progress && <ProgressBar percent={course.progress.percent} label={`Selesai ${course.progress.percent}%`} />}
            </div>
            {course.can_open && <ChevronRight className="size-5 shrink-0 text-muted-foreground" />}
        </div>
    );

    return course.can_open ? (
        <Link href={`/my/classes/${course.class_id}`} className="block rounded-lg border bg-card transition-colors hover:bg-accent/40">
            {body}
        </Link>
    ) : (
        <div className="rounded-lg border bg-card opacity-80">{body}</div>
    );
}

export default function Index({ courses }: { courses: MyCourse[] }) {
    return (
        <AppLayout title="Course Saya" breadcrumbs={[{ label: 'Course Saya' }]}>
            <div className="mx-auto w-full max-w-2xl space-y-4">
                <div>
                    <h1 className="text-lg font-semibold tracking-tight">Course Saya</h1>
                    <p className="text-sm text-muted-foreground">Course sesuai program studi Anda, sudah disediakan sejak login.</p>
                </div>

                {courses.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                        Belum ada course. Course Anda disiapkan admin sesuai program studi saat daftar ulang; hubungi admin kampus bila belum muncul.
                    </p>
                ) : (
                    <div className="grid gap-3">
                        {courses.map((course) => (
                            <CourseCard key={course.id} course={course} />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
