import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import { Table, TableCell, TableHeader, TableRow } from '@tiptap/extension-table';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Code2,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Strikethrough,
    Table2,
    Underline,
    Undo2,
    Unlink,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/core/components/ui/button';
import { Input } from '@/core/components/ui/input';

interface RichTextEditorProps {
    value: string;
    onChange: (html: string) => void;
    invalid?: boolean;
}

function ToolButton({ label, active, disabled, onClick, children }: { label: string; active?: boolean; disabled?: boolean; onClick: () => void; children: ReactNode }) {
    return (
        <Button
            type="button"
            variant={active ? 'secondary' : 'ghost'}
            size="icon-sm"
            aria-label={label}
            aria-pressed={active}
            title={label}
            disabled={disabled}
            onClick={onClick}
        >
            {children}
        </Button>
    );
}

/** Tautan hanya https (sama seperti aturan server); selain itu ditolak sebelum masuk ke editor. */
function normalizeHttps(raw: string): string | null {
    try {
        const url = new URL(raw.trim());

        return url.protocol === 'https:' ? url.toString() : null;
    } catch {
        return null;
    }
}

function Toolbar({ editor }: { editor: Editor }) {
    const [linkOpen, setLinkOpen] = useState(false);
    const [link, setLink] = useState('');
    const [linkError, setLinkError] = useState(false);

    // Status tombol diperbarui setiap transaksi editor (React tidak merender ulang otomatis).
    const state = useEditorState({
        editor,
        selector: ({ editor: e }) => ({
            bold: e.isActive('bold'),
            italic: e.isActive('italic'),
            underline: e.isActive('underline'),
            strike: e.isActive('strike'),
            h2: e.isActive('heading', { level: 2 }),
            h3: e.isActive('heading', { level: 3 }),
            bullet: e.isActive('bulletList'),
            ordered: e.isActive('orderedList'),
            quote: e.isActive('blockquote'),
            code: e.isActive('codeBlock'),
            link: e.isActive('link'),
            canUndo: e.can().undo(),
            canRedo: e.can().redo(),
        }),
    });
    const chain = () => editor.chain().focus();

    const applyLink = () => {
        const href = normalizeHttps(link);
        if (href === null) {
            setLinkError(true);

            return;
        }
        chain().extendMarkRange('link').setLink({ href }).run();
        setLink('');
        setLinkError(false);
        setLinkOpen(false);
    };

    return (
        <div className="border-b p-1.5">
            <div className="flex flex-wrap items-center gap-0.5" role="toolbar" aria-label="Pemformatan teks">
                <ToolButton label="Tebal" active={state.bold} onClick={() => chain().toggleBold().run()}><Bold /></ToolButton>
                <ToolButton label="Miring" active={state.italic} onClick={() => chain().toggleItalic().run()}><Italic /></ToolButton>
                <ToolButton label="Garis bawah" active={state.underline} onClick={() => chain().toggleUnderline().run()}><Underline /></ToolButton>
                <ToolButton label="Coret" active={state.strike} onClick={() => chain().toggleStrike().run()}><Strikethrough /></ToolButton>
                <span className="mx-1 h-5 w-px bg-border" />
                <ToolButton label="Judul 2" active={state.h2} onClick={() => chain().toggleHeading({ level: 2 }).run()}><Heading2 /></ToolButton>
                <ToolButton label="Judul 3" active={state.h3} onClick={() => chain().toggleHeading({ level: 3 }).run()}><Heading3 /></ToolButton>
                <ToolButton label="Daftar bullet" active={state.bullet} onClick={() => chain().toggleBulletList().run()}><List /></ToolButton>
                <ToolButton label="Daftar bernomor" active={state.ordered} onClick={() => chain().toggleOrderedList().run()}><ListOrdered /></ToolButton>
                <ToolButton label="Kutipan" active={state.quote} onClick={() => chain().toggleBlockquote().run()}><Quote /></ToolButton>
                <ToolButton label="Blok kode" active={state.code} onClick={() => chain().toggleCodeBlock().run()}><Code2 /></ToolButton>
                <ToolButton label="Sisipkan tabel" onClick={() => chain().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()}><Table2 /></ToolButton>
                <span className="mx-1 h-5 w-px bg-border" />
                <ToolButton label="Tautan" active={state.link || linkOpen} onClick={() => setLinkOpen((open) => !open)}><Link2 /></ToolButton>
                <ToolButton label="Hapus tautan" disabled={!state.link} onClick={() => chain().extendMarkRange('link').unsetLink().run()}><Unlink /></ToolButton>
                <span className="mx-1 h-5 w-px bg-border" />
                <ToolButton label="Urungkan" disabled={!state.canUndo} onClick={() => chain().undo().run()}><Undo2 /></ToolButton>
                <ToolButton label="Ulangi" disabled={!state.canRedo} onClick={() => chain().redo().run()}><Redo2 /></ToolButton>
            </div>
            {linkOpen && (
                <div className="mt-1.5 flex items-center gap-1.5">
                    <Input
                        value={link}
                        onChange={(e) => {
                            setLink(e.target.value);
                            setLinkError(false);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                applyLink();
                            }
                        }}
                        placeholder="https://..."
                        aria-label="Alamat tautan (https)"
                        aria-invalid={linkError}
                        className="h-8"
                    />
                    <Button type="button" size="sm" onClick={applyLink}>Terapkan</Button>
                </div>
            )}
            {linkError && <p className="mt-1 text-xs font-medium text-destructive">Tautan harus berawalan https://</p>}
        </div>
    );
}

/**
 * Editor teks kaya: mesin Tiptap, toolbar buatan sendiri (D8a). Keluaran HTML TIDAK dipercaya klien:
 * server menyanitasi allow-list sebelum menyimpan.
 */
export default function RichTextEditor({ value, onChange, invalid = false }: RichTextEditorProps) {
    const editor = useEditor({
        extensions: [
            StarterKit.configure({ heading: { levels: [2, 3] }, link: { openOnClick: false, protocols: ['https'] } }),
            Table.configure({ resizable: false }),
            TableRow,
            TableHeader,
            TableCell,
        ],
        content: value,
        editorProps: {
            attributes: {
                class: 'rich-content min-h-48 max-h-[28rem] overflow-y-auto px-3 py-2 outline-none',
                'aria-label': 'Isi materi',
            },
        },
        onUpdate: ({ editor: e }) => onChange(e.isEmpty ? '' : e.getHTML()),
    });

    if (!editor) {
        return <div className="min-h-48 rounded-lg border" />;
    }

    return (
        <div className={`rounded-lg border bg-background focus-within:ring-3 focus-within:ring-ring/50 ${invalid ? 'border-destructive' : 'border-input'}`}>
            <Toolbar editor={editor} />
            <EditorContent editor={editor} />
        </div>
    );
}
