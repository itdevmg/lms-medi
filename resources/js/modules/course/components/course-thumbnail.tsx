import { ImageOff } from 'lucide-react';

/** Thumbnail kecil dari rute ber-auth (berkas ada di storage privat). */
export function CourseThumbnail({ id, has, title }: { id: number; has: boolean; title: string }) {
    if (!has) {
        return (
            <span className="flex size-10 items-center justify-center rounded-md bg-muted text-muted-foreground" aria-hidden="true">
                <ImageOff className="size-4" />
            </span>
        );
    }

    return <img src={`/admin/courses/${id}/thumbnail`} alt={`Thumbnail ${title}`} loading="lazy" className="size-10 rounded-md object-cover" />;
}
