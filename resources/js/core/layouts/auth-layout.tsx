import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { GraduationCap } from 'lucide-react';

interface AuthLayoutProps {
    children: ReactNode;
    title?: string;
    heading?: string;
    description?: string;
}

export const AuthLayout = ({
    children,
    title = 'Masuk',
    heading,
    description,
}: AuthLayoutProps) => (
    <div className="grid min-h-svh bg-background text-foreground lg:h-svh lg:grid-cols-2 lg:overflow-hidden">
        <Head title={title} />

        <div className="flex min-h-0 flex-col gap-4 p-4 sm:p-6 md:px-10 md:py-6">
            <div className="flex items-center gap-3">
                <div className="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                    <GraduationCap className="size-4" />
                </div>
                <div className="flex flex-col leading-tight">
                    <span className="text-sm font-semibold">
                        LMS
                    </span>
                    <span className="text-xs text-muted-foreground">
                        Learning Management System
                    </span>
                </div>
            </div>

            <div className="flex min-h-0 flex-1 items-start justify-center py-4 sm:items-center">
                <div className="w-full max-w-sm space-y-4">
                    {(heading || description) && (
                        <div className="space-y-1.5">
                            {heading && (
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {heading}
                                </h1>
                            )}
                            {description && (
                                <p className="text-sm text-muted-foreground">
                                    {description}
                                </p>
                            )}
                        </div>
                    )}
                    {children}
                </div>
            </div>

            <p className="text-xs text-muted-foreground">
                &copy; {new Date().getFullYear()} LMS.
            </p>
        </div>

        <div className="hidden flex-col items-center justify-center gap-3 bg-muted p-10 text-center lg:flex">
            <div className="flex size-14 items-center justify-center rounded-2xl bg-primary text-primary-foreground">
                <GraduationCap className="size-7" />
            </div>
            <p className="text-lg font-semibold tracking-tight">
                Belajar dan mengajar dalam satu sistem
            </p>
            <p className="max-w-xs text-sm text-muted-foreground">
                Course, materi, tugas, quiz, dan nilai terpusat.
            </p>
        </div>
    </div>
);

export default AuthLayout;
