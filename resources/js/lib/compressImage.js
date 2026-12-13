import { planAttempts, shouldSkip, TARGET_BYTES } from './compressPlan';

const MAX_PARALLEL = 2;
let active = 0;
const waiting = [];

function encode(canvas, quality) {
    if (typeof canvas.convertToBlob === 'function') {
        return canvas.convertToBlob({ type: 'image/webp', quality });
    }

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
}

function makeCanvas(width, height) {
    if (typeof OffscreenCanvas !== 'undefined') {
        return new OffscreenCanvas(width, height);
    }
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    return canvas;
}

async function compress(file) {
    const untouched = { file, originalSize: file.size, newSize: file.size, compressed: false };
    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return untouched;
    }

    try {
        if (shouldSkip({ type: file.type, size: file.size, width: bitmap.width, height: bitmap.height })) {
            return untouched;
        }

        let best = null;
        for (const attempt of planAttempts(bitmap.width, bitmap.height)) {
            const canvas = makeCanvas(attempt.width, attempt.height);
            canvas.getContext('2d').drawImage(bitmap, 0, 0, attempt.width, attempt.height);
            const blob = await encode(canvas, attempt.quality);
            if (!blob || blob.type !== 'image/webp') {
                continue;
            }
            if (!best || blob.size < best.size) {
                best = blob;
            }
            if (blob.size <= TARGET_BYTES) {
                break;
            }
        }

        if (!best || best.size >= file.size) {
            return untouched;
        }

        const name = `${file.name.replace(/\.[^.]+$/, '')}.webp`;

        return { file: new File([best], name, { type: 'image/webp', lastModified: Date.now() }), originalSize: file.size, newSize: best.size, compressed: true };
    } catch {
        return untouched;
    } finally {
        bitmap.close?.();
    }
}

/** Shrink a raster image to about 500 KB as WebP; resolves with the original file when that is not possible or not useful. */
export function compressImage(file) {
    return new Promise((resolve) => {
        const run = async () => {
            active += 1;
            try {
                resolve(await compress(file));
            } finally {
                active -= 1;
                waiting.shift()?.();
            }
        };

        if (active < MAX_PARALLEL) {
            run();
        } else {
            waiting.push(run);
        }
    });
}
