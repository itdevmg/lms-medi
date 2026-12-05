import React, { useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Info,
    RefreshCw,
    Trash2,
    X,
    XCircle,
} from 'lucide-react';

export type ToastType =
    | 'create'
    | 'delete'
    | 'update'
    | 'success'
    | 'error'
    | 'warning'
    | 'info';

export interface ToastItem {
    id: string;
    type: ToastType;
    message: string;
    title?: string;
    duration?: number;
}

export interface FlashPayload {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
    info?: string | null;
    delete?: string | null;
    timestamp?: number | null;
}

type ToastListener = (toasts: ToastItem[]) => void;

class ToastManager {
    private listeners: ToastListener[] = [];
    private toasts: ToastItem[] = [];

    public subscribe(listener: ToastListener): () => void {
        this.listeners.push(listener);
        listener(this.toasts);
        return () => {
            this.listeners = this.listeners.filter((l) => l !== listener);
        };
    }

    private notify(): void {
        for (const listener of this.listeners) {
            listener([...this.toasts]);
        }
    }

    public show(
        type: ToastType,
        message: string,
        options?: { title?: string; duration?: number },
    ): string {
        const id = Math.random().toString(36).substring(2, 9);
        const item: ToastItem = {
            id,
            type,
            message,
            title: options?.title,
            duration: options?.duration ?? 4500,
        };

        this.toasts.push(item);
        this.notify();

        if (item.duration && item.duration > 0) {
            setTimeout(() => {
                this.dismiss(id);
            }, item.duration);
        }

        return id;
    }

    public dismiss(id: string): void {
        this.toasts = this.toasts.filter((t) => t.id !== id);
        this.notify();
    }
}

const manager = new ToastManager();

export const toast = {
    create: (
        message: string,
        options?: { title?: string; duration?: number },
    ) => manager.show('create', message, options),
    delete: (
        message: string,
        options?: { title?: string; duration?: number },
    ) => manager.show('delete', message, options),
    update: (
        message: string,
        options?: { title?: string; duration?: number },
    ) => manager.show('update', message, options),
    success: (
        message: string,
        options?: { title?: string; duration?: number },
    ) => manager.show('success', message, options),
    error: (message: string, options?: { title?: string; duration?: number }) =>
        manager.show('error', message, options),
    warning: (
        message: string,
        options?: { title?: string; duration?: number },
    ) => manager.show('warning', message, options),
    info: (message: string, options?: { title?: string; duration?: number }) =>
        manager.show('info', message, options),
    dismiss: (id: string) => manager.dismiss(id),
};

const toastConfig: Record<
    ToastType,
    {
        icon: React.ComponentType<{ className?: string }>;
        iconWrapper: string;
        cardBg: string;
        borderColor: string;
        titleColor: string;
        textColor: string;
        closeColor: string;
        defaultTitle: string;
    }
> = {
    create: {
        icon: CheckCircle2,
        iconWrapper: 'bg-emerald-600 text-white shadow-xs',
        cardBg: 'bg-emerald-50/95',
        borderColor: 'border-emerald-300',
        titleColor: 'text-emerald-950',
        textColor: 'text-emerald-800',
        closeColor:
            'text-emerald-600 hover:text-emerald-800 hover:bg-emerald-100/60',
        defaultTitle: 'Berhasil Ditambahkan',
    },
    success: {
        icon: CheckCircle2,
        iconWrapper: 'bg-emerald-600 text-white shadow-xs',
        cardBg: 'bg-emerald-50/95',
        borderColor: 'border-emerald-300',
        titleColor: 'text-emerald-950',
        textColor: 'text-emerald-800',
        closeColor:
            'text-emerald-600 hover:text-emerald-800 hover:bg-emerald-100/60',
        defaultTitle: 'Berhasil',
    },
    delete: {
        icon: Trash2,
        iconWrapper: 'bg-rose-600 text-white shadow-xs',
        cardBg: 'bg-rose-50/95',
        borderColor: 'border-rose-300',
        titleColor: 'text-rose-950',
        textColor: 'text-rose-800',
        closeColor: 'text-rose-600 hover:text-rose-800 hover:bg-rose-100/60',
        defaultTitle: 'Berhasil Dihapus',
    },
    update: {
        icon: RefreshCw,
        iconWrapper: 'bg-indigo-600 text-white shadow-xs',
        cardBg: 'bg-indigo-50/95',
        borderColor: 'border-indigo-300',
        titleColor: 'text-indigo-950',
        textColor: 'text-indigo-800',
        closeColor:
            'text-indigo-600 hover:text-indigo-800 hover:bg-indigo-100/60',
        defaultTitle: 'Berhasil Diperbarui',
    },
    error: {
        icon: XCircle,
        iconWrapper: 'bg-red-600 text-white shadow-xs',
        cardBg: 'bg-red-50/95',
        borderColor: 'border-red-300',
        titleColor: 'text-red-950',
        textColor: 'text-red-800',
        closeColor: 'text-red-600 hover:text-red-800 hover:bg-red-100/60',
        defaultTitle: 'Terjadi Kesalahan',
    },
    warning: {
        icon: AlertTriangle,
        iconWrapper: 'bg-amber-500 text-white shadow-xs',
        cardBg: 'bg-amber-50/95',
        borderColor: 'border-amber-300',
        titleColor: 'text-amber-950',
        textColor: 'text-amber-800',
        closeColor:
            'text-amber-600 hover:text-amber-800 hover:bg-amber-100/60',
        defaultTitle: 'Peringatan',
    },
    info: {
        icon: Info,
        iconWrapper: 'bg-sky-600 text-white shadow-xs',
        cardBg: 'bg-sky-50/95',
        borderColor: 'border-sky-300',
        titleColor: 'text-sky-950',
        textColor: 'text-sky-800',
        closeColor: 'text-sky-600 hover:text-sky-800 hover:bg-sky-100/60',
        defaultTitle: 'Informasi',
    },
};

/** Kata pada pesan sukses yang menandakan perubahan data (bukan penambahan), agar judul toast sesuai aksinya. */
const UPDATE_WORDS = ['perbarui', 'diubah', 'diganti', 'disimpan', 'update', 'edit'];

const dispatchFlashToast = (flash: FlashPayload) => {
    if (flash.delete) {
        toast.delete(flash.delete);
        return;
    }

    if (flash.success) {
        const lower = flash.success.toLowerCase();
        if (lower.includes('hapus') || lower.includes('delete')) {
            toast.delete(flash.success);
        } else if (UPDATE_WORDS.some((word) => lower.includes(word))) {
            toast.update(flash.success);
        } else {
            toast.create(flash.success);
        }
        return;
    }

    if (flash.error) {
        toast.error(flash.error);
        return;
    }
    if (flash.warning) {
        toast.warning(flash.warning);
        return;
    }
    if (flash.info) {
        toast.info(flash.info);
    }
};

export const Toaster = () => {
    const [toasts, setToasts] = useState<ToastItem[]>([]);
    const page = usePage<{ flash?: FlashPayload }>();
    const lastHandledKey = useRef<string | null>(null);

    // Subscribe to programmatic toasts
    useEffect(() => {
        return manager.subscribe((nextToasts) => {
            setToasts(nextToasts);
        });
    }, []);

    const processFlash = (flash?: FlashPayload) => {
        if (!flash) return;
        const hasMessage = Boolean(
            flash.delete ||
                flash.success ||
                flash.error ||
                flash.warning ||
                flash.info,
        );
        if (!hasMessage) return;

        // Gunakan timestamp atau gabungan isi pesan sebagai identifier unik
        const flashKey = flash.timestamp
            ? `${flash.timestamp}`
            : `${flash.delete || ''}-${flash.success || ''}-${flash.error || ''}-${flash.warning || ''}-${flash.info || ''}`;

        if (lastHandledKey.current === flashKey) {
            return;
        }
        lastHandledKey.current = flashKey;

        dispatchFlashToast(flash);
    };

    // 1. Eksekusi pada initial render atau saat props flash berubah di React lifecycle
    const flash = page.props.flash;
    useEffect(() => {
        processFlash(flash);
    }, [flash, flash?.timestamp]);

    // 2. Eksekusi langsung pada event router Inertia (menjamin delete/edit ke-2x di halaman yang sama selalu muncul)
    useEffect(() => {
        const removeListener = router.on('success', (event) => {
            const eventFlash = (
                event.detail.page.props as { flash?: FlashPayload }
            )?.flash;
            processFlash(eventFlash);
        });

        return () => removeListener();
    }, []);

    if (toasts.length === 0) {
        return null;
    }

    return (
        <div
            aria-live="polite"
            className="fixed top-4 right-4 z-50 flex w-84 max-w-[calc(100vw-2rem)] flex-col gap-2.5 pointer-events-none"
        >
            {toasts.map((item) => {
                const config = toastConfig[item.type];
                const IconComponent = config.icon;

                return (
                    <div
                        key={item.id}
                        role="alert"
                        className={`pointer-events-auto flex items-start gap-3 rounded-xl border ${config.borderColor} ${config.cardBg} p-3.5 shadow-lg shadow-slate-900/5 backdrop-blur-xs transition-all duration-300 animate-in fade-in slide-in-from-top-2`}
                    >
                        <div
                            className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-lg ${config.iconWrapper}`}
                        >
                            <IconComponent className="h-4 w-4" />
                        </div>

                        <div className="min-w-0 flex-1 pt-0.5">
                            <p
                                className={`text-xs font-bold ${config.titleColor}`}
                            >
                                {item.title ?? config.defaultTitle}
                            </p>
                            <p
                                className={`mt-0.5 text-xs ${config.textColor} leading-snug`}
                            >
                                {item.message}
                            </p>
                        </div>

                        <button
                            type="button"
                            onClick={() => toast.dismiss(item.id)}
                            className={`shrink-0 rounded-md p-1 transition-colors ${config.closeColor}`}
                            aria-label="Close notification"
                        >
                            <X className="h-3.5 w-3.5" />
                        </button>
                    </div>
                );
            })}
        </div>
    );
};
