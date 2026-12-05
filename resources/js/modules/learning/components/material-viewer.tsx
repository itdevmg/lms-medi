import { ExternalLink, FileText } from 'lucide-react';
import { lazy, Suspense } from 'react';
import { SafeHtml } from '@/core/components/safe-html';
import { Button } from '@/core/components/ui/button';
import type { MaterialDetail } from '../types';

// pdf.js besar: dimuat hanya saat ada materi PDF.
const PdfViewer = lazy(() => import('./pdf-viewer'));

function formatSize(bytes: number | null): string {
    if (bytes === null) {
        return '';
    }

    return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/** Menampilkan materi menurut tipenya. HTML hanya dari server (sudah disanitasi); video hanya embed host tepercaya. */
export function MaterialViewer({ material }: { material: MaterialDetail }) {
    const downloadUrl = `/learning/materials/${material.id}/download`;

    switch (material.type) {
        case 'rich_text':
            return <SafeHtml html={material.body} />;

        case 'external_link':
            return (
                <Button variant="outline" render={<a href={material.url} target="_blank" rel="noopener noreferrer" />}>
                    <ExternalLink data-icon="inline-start" />
                    Buka tautan
                </Button>
            );

        case 'video':
            return material.embed_url ? (
                <div className="aspect-video w-full overflow-hidden rounded-lg border">
                    <iframe
                        src={material.embed_url}
                        title={material.title}
                        className="size-full"
                        allow="fullscreen; picture-in-picture"
                        allowFullScreen
                        referrerPolicy="strict-origin-when-cross-origin"
                        sandbox="allow-scripts allow-same-origin allow-presentation"
                    />
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">Video tidak dapat ditampilkan.</p>
            );

        default:
            return (
                <div className="space-y-3">
                    {material.type === 'pdf' && (
                        <Suspense fallback={<div className="h-64 animate-pulse rounded-lg border bg-muted/40" />}>
                            <PdfViewer url={downloadUrl} title={material.title} />
                        </Suspense>
                    )}
                    <Button variant="outline" render={<a href={downloadUrl} />}>
                        <FileText data-icon="inline-start" />
                        {material.original_name} {material.size_bytes !== null && `(${formatSize(material.size_bytes)})`}
                    </Button>
                </div>
            );
    }
}
