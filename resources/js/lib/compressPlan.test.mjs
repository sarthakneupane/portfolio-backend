import assert from 'node:assert/strict';
import { test } from 'node:test';
import { fitWithin, formatBytes, MAX_EDGE, MIN_EDGE, planAttempts, shouldSkip, TARGET_BYTES } from './compressPlan.js';

test('target is 500 KB', () => {
    assert.equal(TARGET_BYTES, 500 * 1024);
});

test('skips non-raster types, small files and keeps big rasters', () => {
    assert.equal(shouldSkip({ type: 'application/pdf', size: 9_000_000, width: 0, height: 0 }), true);
    assert.equal(shouldSkip({ type: 'image/gif', size: 9_000_000, width: 800, height: 600 }), true);
    assert.equal(shouldSkip({ type: 'image/jpeg', size: 300_000, width: 1600, height: 900 }), true);
    assert.equal(shouldSkip({ type: 'image/jpeg', size: 300_000, width: 4000, height: 3000 }), false);
    assert.equal(shouldSkip({ type: 'image/png', size: 4_000_000, width: 1600, height: 900 }), false);
});

test('fitWithin scales the long edge and keeps the ratio', () => {
    assert.deepEqual(fitWithin(4000, 3000, 2000), { width: 2000, height: 1500 });
    assert.deepEqual(fitWithin(3000, 4000, 2000), { width: 1500, height: 2000 });
    assert.deepEqual(fitWithin(800, 600, 2000), { width: 800, height: 600 });
});

test('planAttempts starts big and good, then lowers quality before size', () => {
    const attempts = planAttempts(4000, 3000);
    assert.deepEqual(attempts[0], { width: 2000, height: 1500, quality: 0.85 });
    assert.equal(attempts[1].width, 2000);
    assert.ok(attempts[1].quality < 0.85);
    const firstSmaller = attempts.findIndex((a) => a.width < 2000);
    assert.ok(firstSmaller > 1);
    assert.equal(attempts[firstSmaller].quality, 0.85);
});

test('planAttempts never goes below the quality floor or the minimum edge', () => {
    const attempts = planAttempts(6000, 4000);
    assert.ok(attempts.every((a) => a.quality >= 0.5 && a.quality <= 0.85));
    assert.ok(attempts.every((a) => Math.max(a.width, a.height) >= MIN_EDGE));
    assert.ok(attempts.every((a) => Math.max(a.width, a.height) <= MAX_EDGE));
});

test('planAttempts keeps small images at their own size', () => {
    const attempts = planAttempts(800, 600);
    assert.ok(attempts.length > 0);
    assert.ok(attempts.every((a) => a.width === 800 && a.height === 600));
});

test('formatBytes is human readable', () => {
    assert.equal(formatBytes(512), '512 B');
    assert.equal(formatBytes(412 * 1024), '412 KB');
    assert.equal(formatBytes(2.4 * 1024 * 1024), '2.4 MB');
});
