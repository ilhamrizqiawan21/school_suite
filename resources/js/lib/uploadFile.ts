export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

/** Mengecilkan foto sebelum dikirim. Berkas asli dikembalikan bila hasilnya tidak lebih kecil. */
export async function compressImage(file: File, maxSide = 1600, quality = 0.85): Promise<File> {
    if (!file.type.startsWith('image/')) return file;
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();
        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (blob && (scale < 1 || blob.size < file.size)) return new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' });
    } catch { /* Peramban tidak bisa membaca gambarnya; kirim berkas asli. */ }
    return file;
}
