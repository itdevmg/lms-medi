import React, { ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { BottomNav } from '@/core/components/bottom-nav';
import { AppSidebar } from '@/core/components/sidebar/app-sidebar';
import { SidebarProvider, SidebarTrigger } from '@/core/components/ui/sidebar';
import { Toaster } from '@/core/components/ui/toaster';

export interface BreadcrumbItem {
    label: string;
    href?: string;
}

interface AuthenticatedLayoutProps {
    children: ReactNode;
    title?: string;
    breadcrumbs?: BreadcrumbItem[];
}

export function AuthenticatedLayout({
    children,
    title,
    breadcrumbs,
}: AuthenticatedLayoutProps) {
    const pageTitle =
        title ||
        (breadcrumbs && breadcrumbs.length > 0
            ? breadcrumbs[breadcrumbs.length - 1].label
            : undefined);

    // Di ponsel jalur breadcrumb diganti satu tautan kembali ke induk terdekat.
    const parent = [...(breadcrumbs ?? [])].slice(0, -1).reverse().find((item) => item.href);

    return (
        <SidebarProvider>
            {pageTitle && <Head title={pageTitle} />}

            {/* Toaster Notification System */}
            <Toaster />

            {/* Sidebar menempel di sisi kiri */}
            <AppSidebar />

            {/* Konten Halaman */}
            <main className="flex min-h-screen flex-1 min-w-0 flex-col bg-muted/30">
                <header className="flex h-16 shrink-0 items-center gap-3 border-b bg-background/80 backdrop-blur-xs px-4 md:px-6">
                    <SidebarTrigger className="text-muted-foreground hover:text-foreground transition-colors" />

                    {parent?.href && (
                        <Link href={parent.href} aria-label={`Kembali ke ${parent.label}`} className="-ml-1 flex size-11 shrink-0 items-center justify-center rounded-lg text-muted-foreground md:hidden">
                            <ChevronLeft className="size-5" />
                        </Link>
                    )}

                    <div className="hidden h-4 w-px bg-border md:block" />

                    {breadcrumbs && breadcrumbs.length > 0 ? (
                        <nav
                            aria-label="Breadcrumb"
                            className="flex min-w-0 items-center gap-2 text-sm"
                        >
                            {breadcrumbs.map((item, index) => {
                                const isLast = index === breadcrumbs.length - 1;
                                return (
                                    // Di ponsel hanya butir terakhir yang tampil (hemat ruang); jalur lengkap di layar lebar.
                                    <React.Fragment key={index}>
                                        {index > 0 && (
                                            <ChevronRight className="hidden h-3.5 w-3.5 shrink-0 text-slate-400 md:block" />
                                        )}
                                        {item.href && !isLast ? (
                                            <Link
                                                href={item.href}
                                                className="hidden text-slate-500 font-medium transition-colors hover:text-corporate-700 md:inline"
                                            >
                                                {item.label}
                                            </Link>
                                        ) : (
                                            <span className={`truncate font-semibold text-slate-800 ${isLast ? '' : 'hidden md:inline'}`}>
                                                {item.label}
                                            </span>
                                        )}
                                    </React.Fragment>
                                );
                            })}
                        </nav>
                    ) : title ? (
                        <span className="text-sm font-semibold text-slate-800">{title}</span>
                    ) : null}
                </header>

                <div className="flex-1 p-4 pb-24 md:p-6">{children}</div>
            </main>

            <BottomNav />
        </SidebarProvider>
    );
}

export default AuthenticatedLayout;
export { AuthenticatedLayout as AppLayout };
