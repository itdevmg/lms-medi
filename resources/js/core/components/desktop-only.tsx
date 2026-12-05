import { Monitor } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/core/components/ui/button';
import { useIsMobile } from '@/core/hooks/use-mobile';

/**
 * Pembungkus halaman desktop-first (course builder, editor materi, bank soal). Di layar ponsel pengguna melihat
 * saran memakai laptop, tetapi tetap boleh melanjutkan (mis. perbaikan kecil darurat). `enabled=false` melewatkannya
 * (mis. halaman yang sama dipakai peserta mobile-first dan pengelola desktop-first).
 */
export function DesktopOnly({ children, what = 'Halaman ini', enabled = true }: { children: ReactNode; what?: string; enabled?: boolean }) {
    const isMobile = useIsMobile();
    const [proceed, setProceed] = useState(false);

    if (!enabled || !isMobile || proceed) {
        return <>{children}</>;
    }

    return (
        <div className="mx-auto max-w-sm space-y-4 rounded-xl border bg-card p-6 text-center">
            <span className="mx-auto flex size-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <Monitor className="size-6" />
            </span>
            <div className="space-y-1">
                <h2 className="font-semibold">Gunakan laptop</h2>
                <p className="text-sm text-muted-foreground">{what} dirancang untuk layar lebar (mengatur urutan dan menyusun konten). Untuk hasil terbaik, buka dari laptop.</p>
            </div>
            <div className="flex flex-col gap-2">
                <Button variant="outline" className="h-11" onClick={() => window.history.back()}>
                    Kembali
                </Button>
                <Button variant="ghost" className="h-11" onClick={() => setProceed(true)}>
                    Tetap lanjutkan
                </Button>
            </div>
        </div>
    );
}
