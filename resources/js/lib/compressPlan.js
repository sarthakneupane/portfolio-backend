export const TARGET_BYTES = 500 * 1024;
export const MAX_EDGE = 2000;
export const MIN_EDGE = 1200;
const QUALITY_START = 0.85;
const QUALITY_FLOOR = 0.5;
const QUALITY_STEP = 0.07;
const SCALE_STEP = 0.85;
const RASTER_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** True when the file should be uploaded untouched. */
export function shouldSkip({ type, size, width, height }) {
    if (!RASTER_TYPES.includes(type)) {
        return true;
    }

    return size <= TARGET_BYTES && Math.max(width, height) <= MAX_EDGE;
}

/** Scale down so the longest edge is at most maxEdge, keeping the aspect ratio. */
export function fitWithin(width, height, maxEdge) {
    const longest = Math.max(width, height);
    if (longest <= maxEdge) {
        return { width, height };
    }
    const ratio = maxEdge / longest;

    return { width: Math.round(width * ratio), height: Math.round(height * ratio) };
}

/**
 * Encode attempts, best first: for each size step (2000 px, then 85% of that, never below 1200 px)
 * try qualities from 0.85 down to 0.5. Images smaller than 2000 px keep their own size.
 */
export function planAttempts(width, height) {
    const longest = Math.max(width, height);
    const edges = [];
    let edge = Math.min(longest, MAX_EDGE);
    do {
        edges.push(edge);
        edge = Math.round(edge * SCALE_STEP);
    } while (edge >= MIN_EDGE && longest > MIN_EDGE);

    const qualities = [];
    for (let quality = QUALITY_START; quality >= QUALITY_FLOOR - 1e-9; quality -= QUALITY_STEP) {
        qualities.push(Math.round(quality * 100) / 100);
    }

    return edges.flatMap((maxEdge) => {
        const size = fitWithin(width, height, maxEdge);

        return qualities.map((quality) => ({ ...size, quality }));
    });
}

export function formatBytes(bytes) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
