import * as pdfjs from 'pdfjs-dist';
import type { PDFDocumentProxy, RenderTask } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { ChevronLeft, ChevronRight, Expand, Loader2, ZoomIn, ZoomOut } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/core/components/ui/button';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

const ZOOMS = [0.75, 1, 1.25, 1.5, 2];

/**
 * Penampil PDF per halaman (pdf.js, dimuat malas): zoom, pindah halaman, loncat ke nomor halaman, layar penuh.
 * Berkas diambil dari endpoint privat yang sudah memeriksa hak akses; tidak ada URL publik.
 */
export default function PdfViewer({ url, title }: { url: string; title: string }) {
    const box = useRef<HTMLDivElement>(null);
    const canvas = useRef<HTMLCanvasElement>(null);
    const [doc, setDoc] = useState<PDFDocumentProxy | null>(null);
    const [page, setPage] = useState(1);
    const [zoom, setZoom] = useState(1);
    const [width, setWidth] = useState(0);
    const [error, setError] = useState(false);

    useEffect(() => {
        const task = pdfjs.getDocument({ url, withCredentials: true });
        task.promise.then(setDoc, () => setError(true));

        return () => void task.destroy();
    }, [url]);

    useEffect(() => {
        if (!box.current) return;
        const observer = new ResizeObserver(([entry]) => setWidth(Math.floor(entry.contentRect.width)));
        observer.observe(box.current);

        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        if (!doc || !canvas.current || width === 0) return;
        let render: RenderTask | null = null;
        let cancelled = false;

        void doc.getPage(page).then((pdfPage) => {
            if (cancelled || !canvas.current) return;
            const base = pdfPage.getViewport({ scale: 1 });
            const viewport = pdfPage.getViewport({ scale: (width / base.width) * zoom });
            const ratio = window.devicePixelRatio || 1;
            const el = canvas.current;
            el.width = Math.floor(viewport.width * ratio);
            el.height = Math.floor(viewport.height * ratio);
            el.style.width = `${Math.floor(viewport.width)}px`;
            el.style.height = `${Math.floor(viewport.height)}px`;
            render = pdfPage.render({ canvas: el, viewport, transform: ratio === 1 ? undefined : [ratio, 0, 0, ratio, 0, 0] });
            render.promise.catch(() => undefined);
        });

        return () => {
            cancelled = true;
            render?.cancel();
        };
    }, [doc, page, zoom, width]);

    if (error) {
        return <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">PDF tidak dapat ditampilkan. Gunakan tombol unduh.</p>;
    }

    const total = doc?.numPages ?? 0;
    const go = (next: number) => setPage(Math.min(Math.max(1, next), Math.max(total, 1)));
    const step = (delta: number) => setZoom(ZOOMS[Math.min(Math.max(ZOOMS.indexOf(zoom) + delta, 0), ZOOMS.length - 1)]);

    return (
        <div
            ref={box}
            role="document"
            aria-label={title}
            tabIndex={0}
            onKeyDown={(e) => (e.key === 'ArrowRight' ? go(page + 1) : e.key === 'ArrowLeft' ? go(page - 1) : undefined)}
            className="space-y-3 bg-background outline-none"
        >
            <div className="max-h-[75vh] overflow-auto rounded-lg border bg-muted/40">
                {doc ? <canvas ref={canvas} className="mx-auto block max-w-none" aria-label={`Halaman ${page} dari ${total}`} /> : <div className="flex h-64 items-center justify-center"><Loader2 className="animate-spin text-muted-foreground" /></div>}
            </div>

            <div className="mx-auto flex w-full max-w-md items-center justify-center gap-0.5 rounded-xl bg-slate-900 p-1.5 text-white shadow-lg">
                <Button size="icon" variant="ghost" className="size-10 shrink-0 text-white sm:size-11 text-white hover:bg-white/10 hover:text-white" aria-label="Perkecil" disabled={zoom === ZOOMS[0]} onClick={() => step(-1)}><ZoomOut /></Button>
                <Button size="icon" variant="ghost" className="size-10 shrink-0 text-white sm:size-11 text-white hover:bg-white/10 hover:text-white" aria-label="Perbesar" disabled={zoom === ZOOMS[ZOOMS.length - 1]} onClick={() => step(1)}><ZoomIn /></Button>
                <span className="mx-0.5 hidden h-6 w-px bg-white/20 sm:block" />
                <Button size="icon" variant="ghost" className="size-10 shrink-0 text-white sm:size-11 text-white hover:bg-white/10 hover:text-white" aria-label="Halaman sebelumnya" disabled={page <= 1} onClick={() => go(page - 1)}><ChevronLeft /></Button>
                <input
                    type="number"
                    min={1}
                    max={total || 1}
                    value={page}
                    onChange={(e) => go(Number(e.target.value) || 1)}
                    aria-label="Nomor halaman"
                    className="h-9 w-12 shrink-0 rounded-md bg-white px-2 text-center text-sm text-slate-900"
                />
                <span className="px-1 text-sm whitespace-nowrap tabular-nums">/ {total || '–'}</span>
                <Button size="icon" variant="ghost" className="size-10 shrink-0 text-white sm:size-11 text-white hover:bg-white/10 hover:text-white" aria-label="Halaman berikutnya" disabled={page >= total} onClick={() => go(page + 1)}><ChevronRight /></Button>
                <span className="mx-0.5 hidden h-6 w-px bg-white/20 sm:block" />
                <Button size="icon" variant="ghost" className="size-10 shrink-0 text-white sm:size-11 text-white hover:bg-white/10 hover:text-white" aria-label="Layar penuh" onClick={() => void box.current?.requestFullscreen?.()}><Expand /></Button>
            </div>
        </div>
    );
}
