import type { ReactNode } from 'react';
import { AlertTriangle, Trash2 } from 'lucide-react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/core/components/ui/alert-dialog';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
    title?: string;
    subtitle?: string;
    description?: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    destructive?: boolean;
    processing?: boolean;
    keepOpenOnConfirm?: boolean;
    /** Nama spesifik item yang akan dihapus untuk disorot di box pratinjau */
    itemName?: string;
    /** Ikon kustom untuk header modal */
    icon?: ReactNode;
    /** Ikon kustom untuk tombol konfirmasi */
    confirmIcon?: ReactNode;
    /** Menampilkan box peringatan amber permanen (default true jika destructive) */
    showPermanentWarning?: boolean;
    /** Pilihan layout: 'default' (standar tabel dengan header kiri) atau 'centered' (mirip desain prompt) */
    layout?: 'default' | 'centered';
};

export const ConfirmDialog = ({
    open,
    onOpenChange,
    onConfirm,
    title,
    subtitle,
    description,
    confirmLabel,
    cancelLabel = 'Batal',
    destructive = false,
    processing = false,
    keepOpenOnConfirm = false,
    itemName,
    icon,
    confirmIcon,
    showPermanentWarning = true,
    layout = 'default',
}: Props) => {
    const finalTitle =
        title ?? (destructive ? 'Konfirmasi penghapusan' : 'Anda yakin?');
    const finalConfirmLabel =
        confirmLabel ?? (destructive ? 'Ya, hapus' : 'Ya, lanjutkan');
    const finalSubtitle =
        subtitle ??
        (destructive
            ? 'Tindakan ini tidak dapat dibatalkan dari layar ini.'
            : 'Pastikan data sudah benar sebelum melanjutkan.');

    if (layout === 'centered') {
        return (
            <AlertDialog
                open={open}
                onOpenChange={(next) => {
                    if (processing && !next) {
                        return;
                    }
                    onOpenChange(next);
                }}
            >
                <AlertDialogContent
                    size="sm"
                    className="sm:max-w-[390px] p-6 text-center gap-0 rounded-2xl border border-border/80 shadow-xl"
                >
                    <div className="flex flex-col items-center text-center">
                        <div
                            className={`flex size-12 items-center justify-center rounded-full mb-3.5 ${
                                destructive
                                    ? 'bg-rose-50 text-rose-500 ring-6 ring-rose-50/60 dark:bg-rose-950/40 dark:text-rose-400 dark:ring-rose-950/30'
                                    : 'bg-blue-50 text-blue-500 ring-6 ring-blue-50/60 dark:bg-blue-950/40 dark:text-blue-400 dark:ring-blue-950/30'
                            }`}
                        >
                            {icon ?? (
                                <AlertTriangle className="size-6 stroke-[1.75]" />
                            )}
                        </div>

                        <AlertDialogTitle className="text-lg font-bold tracking-tight text-foreground text-center">
                            {finalTitle}
                        </AlertDialogTitle>

                        {(finalSubtitle || description) && (
                            <AlertDialogDescription className="mt-2 text-xs leading-relaxed text-muted-foreground text-center max-w-[320px]">
                                {description ?? finalSubtitle}
                            </AlertDialogDescription>
                        )}
                    </div>

                    {itemName && (
                        <div className="mt-4 rounded-xl border border-border/80 bg-muted/40 p-3 text-left w-full">
                            <span className="mb-0.5 block text-[10px] font-bold tracking-wider text-muted-foreground uppercase">
                                Selected Item:
                            </span>
                            <p className="line-clamp-2 text-xs font-semibold leading-relaxed text-foreground">
                                {itemName}
                            </p>
                        </div>
                    )}

                    <div className="mt-6 flex flex-col gap-2.5 w-full">
                        <AlertDialogAction
                            onClick={(event) => {
                                if (keepOpenOnConfirm) {
                                    event.preventDefault();
                                } else {
                                    onOpenChange(false);
                                }
                                onConfirm();
                            }}
                            disabled={processing}
                            className={
                                destructive
                                    ? 'w-full h-10 gap-1.5 rounded-xl bg-rose-600 px-4 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-rose-700 active:bg-rose-800 dark:bg-rose-600 dark:hover:bg-rose-700 cursor-pointer justify-center'
                                    : 'w-full h-10 rounded-xl px-4 text-xs font-semibold cursor-pointer justify-center'
                            }
                        >
                            {processing ? (
                                'Processing…'
                            ) : (
                                <>
                                    {confirmIcon}
                                    {finalConfirmLabel}
                                </>
                            )}
                        </AlertDialogAction>
                        <AlertDialogCancel
                            disabled={processing}
                            variant="outline"
                            className="w-full h-10 rounded-xl border border-border/80 bg-background px-4 text-xs font-semibold text-foreground hover:bg-muted transition-colors cursor-pointer justify-center"
                        >
                            {cancelLabel}
                        </AlertDialogCancel>
                    </div>
                </AlertDialogContent>
            </AlertDialog>
        );
    }

    return (
        <AlertDialog
            open={open}
            onOpenChange={(next) => {
                if (processing && !next) {
                    return;
                }
                onOpenChange(next);
            }}
        >
            <AlertDialogContent size="default">
                <AlertDialogHeader>
                    <div className="flex items-start gap-3.5">
                        <div
                            className={`flex size-11 shrink-0 items-center justify-center rounded-xl ring-1 ${
                                destructive
                                    ? 'bg-rose-50 text-rose-600 ring-rose-200/80 dark:bg-rose-950/40 dark:text-rose-400 dark:ring-rose-800/60'
                                    : 'bg-blue-50 text-blue-600 ring-blue-200/80 dark:bg-blue-950/40 dark:text-blue-400 dark:ring-blue-800/60'
                            }`}
                        >
                            {icon ??
                                (destructive ? (
                                    <Trash2 className="size-5" />
                                ) : (
                                    <AlertTriangle className="size-5" />
                                ))}
                        </div>
                        <div className="min-w-0 flex-1 pt-0.5">
                            <AlertDialogTitle className="text-base font-semibold tracking-tight text-foreground">
                                {finalTitle}
                            </AlertDialogTitle>
                            {finalSubtitle && (
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {finalSubtitle}
                                </p>
                            )}
                        </div>
                    </div>
                </AlertDialogHeader>

                <div className="space-y-3">
                    {itemName ? (
                        <div className="space-y-2">
                            <p className="text-xs text-muted-foreground">
                                Are you sure you want to delete the following item?
                            </p>
                            <div className="rounded-xl border border-border/80 bg-muted/40 p-3.5">
                                <span className="mb-1 block text-[10px] font-bold tracking-wider text-muted-foreground uppercase">
                                    Selected Item:
                                </span>
                                <p className="line-clamp-2 text-xs font-semibold leading-relaxed text-foreground">
                                    {itemName}
                                </p>
                            </div>
                        </div>
                    ) : (
                        description && (
                            <AlertDialogDescription className="text-xs leading-relaxed text-muted-foreground">
                                {description}
                            </AlertDialogDescription>
                        )
                    )}

                    {destructive && showPermanentWarning && (
                        <div className="flex items-center gap-2 rounded-lg border border-amber-500/20 bg-amber-500/10 px-3 py-2 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                            <AlertTriangle className="size-3.5 shrink-0 text-amber-600 dark:text-amber-400" />
                            <span>
                                Data hanya disembunyikan dari sistem (soft delete);
                                tidak dihapus permanen.
                            </span>
                        </div>
                    )}
                </div>

                <AlertDialogFooter>
                    <AlertDialogCancel
                        disabled={processing}
                        variant="outline"
                        className="h-9 rounded-lg border-border px-4 text-xs font-medium text-foreground hover:bg-muted"
                    >
                        {cancelLabel}
                    </AlertDialogCancel>
                    <AlertDialogAction
                        onClick={(event) => {
                            if (keepOpenOnConfirm) {
                                event.preventDefault();
                            } else {
                                onOpenChange(false);
                            }
                            onConfirm();
                        }}
                        disabled={processing}
                        className={
                            destructive
                                ? 'h-9 gap-1.5 rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-rose-700 active:bg-rose-800 dark:bg-rose-600 dark:hover:bg-rose-700'
                                : 'h-9 rounded-lg px-4 text-xs font-semibold'
                        }
                    >
                        {processing ? (
                            'Processing…'
                        ) : (
                            <>
                                {confirmIcon ?? (destructive && <Trash2 className="size-3.5" />)}
                                {finalConfirmLabel}
                            </>
                        )}
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
};
