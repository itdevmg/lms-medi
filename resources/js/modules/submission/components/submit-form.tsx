import { useForm } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import type { FormEventHandler } from 'react';
import { Field } from '@/core/components/form/field';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';
import { Textarea } from '@/core/components/ui/textarea';
import { compressImage } from '@/lib/compress-image';

/** Kumpulkan tugas: teks, tautan, atau berkas/foto (dikompres di browser; progres unggah ditampilkan). */
export function SubmitForm({ assignmentId, maxKb, resubmit }: { assignmentId: number; maxKb: number; resubmit: boolean }) {
    const { data, setData, post, processing, errors, progress, reset } = useForm<{ body: string; url: string; file: File | null }>({ body: '', url: '', file: null });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(`/my/assignments/${assignmentId}/submissions`, { forceFormData: true, preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <form onSubmit={submit} className="space-y-4 rounded-lg border bg-card p-4" noValidate>
            <h2 className="font-medium">{resubmit ? 'Kumpulkan versi baru' : 'Kumpulkan tugas'}</h2>
            <Field label="Jawaban (teks)" htmlFor="body" error={errors.body}>
                <Textarea id="body" value={data.body} onChange={(e) => setData('body', e.target.value)} rows={5} aria-invalid={!!errors.body} />
            </Field>
            <Field label="Tautan (https)" htmlFor="url" error={errors.url}>
                <Input id="url" inputMode="url" value={data.url} onChange={(e) => setData('url', e.target.value)} placeholder="https://" className="h-11" aria-invalid={!!errors.url} />
            </Field>
            <Field label="Berkas atau foto" htmlFor="file" error={errors.file}>
                <Input
                    id="file"
                    type="file"
                    accept="image/*,.pdf,.doc,.docx,.ppt,.pptx,.txt,.zip"
                    onChange={async (e) => setData('file', e.target.files?.[0] ? await compressImage(e.target.files[0]) : null)}
                    aria-invalid={!!errors.file}
                    className="h-11 py-2"
                />
                <p className="text-xs text-muted-foreground">Maksimal {Math.round(maxKb / 1024)} MB. Foto otomatis diperkecil.</p>
            </Field>
            {progress && <progress value={progress.percentage} max={100} className="h-2 w-full" aria-label="Progres unggah" />}
            <Button type="submit" disabled={processing} className="h-11 w-full sm:w-auto sm:px-8">
                {processing && <Loader2 className="animate-spin" />}
                Kumpulkan
            </Button>
        </form>
    );
}
