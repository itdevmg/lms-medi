import { DesktopOnly } from '@/core/components/desktop-only';
import { ResourceForm } from '@/core/components/form/resource-form';
import type { FieldDef } from '@/core/components/form/resource-form';
import type { Option } from '@/types/crud';
import type { MaterialDetail, UploadLimits } from '../types';

interface MaterialFormProps {
    lessonId: number;
    types: Option[];
    limits: UploadLimits;
    material?: MaterialDetail;
    /** Class tempat pengguna boleh menambah materi lokal (saat membuat). */
    classes?: Option[];
    /** Pengguna boleh menambah materi inti course. */
    canCore?: boolean;
}

const FILE_TYPES = ['pdf', 'document', 'attachment'];
const LINK_HINTS: Record<string, string> = {
    video: 'Tempel tautan video YouTube (youtube.com atau youtu.be). Video diputar lewat embed YouTube, bukan diunggah ke sistem.',
    external_link: 'Tautan harus berawalan https://',
};

const CORE: Option = { value: 'core', label: 'Materi inti (semua kelas pemakai course)' };

export function MaterialForm({ lessonId, types, limits, material, classes = [], canCore = true }: MaterialFormProps) {
    const scopeOptions = canCore ? [CORE, ...classes.map((c) => ({ ...c, label: `Lokal: ${c.label}` }))] : classes.map((c) => ({ ...c, label: `Lokal: ${c.label}` }));
    const fields = (d: Record<string, unknown>): FieldDef[] => {
        const type = String(d.type ?? '');
        const isFile = FILE_TYPES.includes(type);
        const fileHint = isFile
            ? `Format: ${limits.extensions[type]?.join(', ')}. Maksimal ${Math.round(limits.max_kb / 1024)} MB.${material?.has_file ? ` Berkas saat ini: ${material.original_name}. Kosongkan untuk mempertahankannya.` : ''}`
            : undefined;

        return [
            material
                ? { name: 'scope', label: 'Lingkup', type: 'readonly', display: material.class_name ? `Lokal: ${material.class_name}` : 'Materi inti' }
                : { name: 'class_id', label: 'Lingkup materi', type: 'select', options: scopeOptions, hint: 'Materi inti terlihat di semua kelas; materi lokal hanya di satu kelas.' },
            material
                ? { name: 'type', label: 'Tipe', type: 'readonly', display: material.type_label }
                : { name: 'type', label: 'Tipe materi', type: 'select', options: types, resets: ['body', 'url', 'file'] },
            { name: 'title', label: 'Judul materi', type: 'text', hidden: type === '' },
            { name: 'body', label: 'Isi materi', type: 'richtext', hidden: type !== 'rich_text' },
            { name: 'url', label: 'Tautan', type: 'text', placeholder: 'https://', hint: LINK_HINTS[type], hidden: type !== 'video' && type !== 'external_link' },
            { name: 'file', label: 'Berkas', type: 'file', hint: fileHint, hidden: !isFile },
        ];
    };

    return (
        <DesktopOnly what="Penyusunan materi">
            <ResourceForm
                key={material?.id ?? 'new'}
                initial={{ class_id: canCore ? 'core' : (classes[0]?.value ?? ''), type: material?.type ?? '', title: material?.title ?? '', body: material?.body ?? '', url: material?.url ?? '', file: null }}
                fields={fields}
                action={material ? `/learning/materials/${material.id}` : `/learning/lessons/${lessonId}/materials`}
                method={material ? 'put' : 'post'}
                backHref={`/learning/lessons/${material?.lesson_id ?? lessonId}`}
                submitLabel={material ? 'Simpan Perubahan' : 'Tambah Materi'}
            />
        </DesktopOnly>
    );
}
