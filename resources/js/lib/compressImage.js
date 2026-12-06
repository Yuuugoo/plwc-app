/**
 * Shrink a photo in the browser before uploading it.
 *
 * Camera photos are often 10-25 MB; the website never needs more than
 * ~2560px, so we redraw the image at that size and re-encode it. This makes
 * uploads much faster on mobile data and keeps the server's storage small.
 * The camera's rotation (EXIF orientation) is applied.
 *
 * Returns the original file when it is already small, when the browser
 * cannot decode it, or when compression would not make it smaller.
 */
export async function compressImage(file, { maxDimension = 2560, quality = 0.85, skipBelowBytes = 600 * 1024 } = {}) {
    if (typeof createImageBitmap !== 'function' || typeof document === 'undefined') return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file; // e.g. a format this browser can't decode
    }

    const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
    if (scale === 1 && file.size <= skipBelowBytes) {
        bitmap.close?.();
        return file;
    }

    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bitmap, 0, 0, width, height);
    bitmap.close?.();

    // JPEG for photos; WebP for PNG/WebP so transparency survives.
    const type = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp';
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, quality));
    if (!blob || blob.size >= file.size || !['image/jpeg', 'image/webp'].includes(blob.type)) return file;

    const extension = blob.type === 'image/jpeg' ? 'jpg' : 'webp';
    const name = file.name.replace(/\.[^.]+$/, '') + '.' + extension;
    return new File([blob], name, { type: blob.type, lastModified: file.lastModified });
}
