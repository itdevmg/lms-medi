import { cn } from 'cn';

/**
 * Menampilkan HTML materi. HANYA untuk HTML yang sudah disanitasi allow-list di server (HtmlSanitizer, D8a):
 * jangan pernah dipakai untuk string dari sumber lain.
 */
export function SafeHtml({ html, className }: { html: string; className?: string }) {
    return <div className={cn('rich-content', className)} dangerouslySetInnerHTML={{ __html: html }} />;
}
