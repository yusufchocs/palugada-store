const MAX_EDGE = 1600;
const QUALITY = 0.82;

/**
 * Re-encode a photo to WebP in the browser before it is uploaded, so unit
 * galleries stay small enough to upload and serve quickly.
 *
 * Falls back to the original file whenever the browser cannot decode or
 * re-encode it.
 */
export async function compressToWebp(file: File): Promise<File> {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(
            1,
            MAX_EDGE / Math.max(bitmap.width, bitmap.height),
        );
        const width = Math.round(bitmap.width * scale);
        const height = Math.round(bitmap.height * scale);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const context = canvas.getContext('2d');

        if (!context) {
            return file;
        }

        context.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) => {
            canvas.toBlob(resolve, 'image/webp', QUALITY);
        });

        if (!blob) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.webp';

        return new File([blob], name, {
            type: 'image/webp',
            lastModified: Date.now(),
        });
    } catch {
        return file;
    }
}

/**
 * Compress a list of picked files, keeping their order.
 */
export function compressAllToWebp(files: File[]): Promise<File[]> {
    return Promise.all(files.map(compressToWebp));
}
