const MAX_SIDE = 1600;
const QUALITY = 0.8;

/**
 * Memperkecil foto (maks. 1.600 px sisi terpanjang, JPEG) sebelum diunggah — hemat kuota dan waktu unggah di
 * ponsel. Berkas non-gambar, GIF, atau gambar yang sudah kecil dikembalikan apa adanya; bila kompresi gagal,
 * berkas asli yang dikirim (validasi ukuran sebenarnya tetap di server).
 */
export async function compressImage(file: File): Promise<File> {
    if (!file.type.startsWith('image/') || file.type === 'image/gif') {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));

        if (scale === 1 && file.size < 1_000_000) {
            bitmap.close();

            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));

        return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
}
