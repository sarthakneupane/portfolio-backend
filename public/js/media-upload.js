/**
 * Shrinks heavy photos in the browser before the media upload form is submitted, and reports progress
 * with admin toasts (window.adminToast). Plain script, no bundler: any <input type="file" data-compress>
 * is compressed to about 500 KB as WebP (longest edge 2000 px) and its form is then submitted.
 * Files that cannot be compressed upload untouched. data-max-bytes is the server's per-file limit.
 */
(function () {
    var TARGET_BYTES = 500 * 1024;
    var MAX_EDGE = 2000;
    var MIN_EDGE = 1200;
    var RASTER = ['image/jpeg', 'image/png', 'image/webp'];

    function toast(message, options) {
        return window.adminToast ? window.adminToast(message, options) : { update: function () {}, close: function () {} };
    }

    function formatBytes(bytes) {
        if (bytes < 1024) { return bytes + ' B'; }
        if (bytes < 1024 * 1024) { return Math.round(bytes / 1024) + ' KB'; }
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function fitWithin(width, height, maxEdge) {
        var longest = Math.max(width, height);
        if (longest <= maxEdge) { return { width: width, height: height }; }
        var ratio = maxEdge / longest;
        return { width: Math.round(width * ratio), height: Math.round(height * ratio) };
    }

    function planAttempts(width, height) {
        var longest = Math.max(width, height);
        var edges = [];
        var edge = Math.min(longest, MAX_EDGE);
        do {
            edges.push(edge);
            edge = Math.round(edge * 0.85);
        } while (edge >= MIN_EDGE && longest > MIN_EDGE);

        var attempts = [];
        edges.forEach(function (maxEdge) {
            var size = fitWithin(width, height, maxEdge);
            for (var quality = 0.85; quality >= 0.5 - 1e-9; quality -= 0.07) {
                attempts.push({ width: size.width, height: size.height, quality: Math.round(quality * 100) / 100 });
            }
        });
        return attempts;
    }

    function toWebp(canvas, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/webp', quality); });
    }

    async function compress(file) {
        if (RASTER.indexOf(file.type) === -1 || typeof createImageBitmap !== 'function') { return file; }

        var bitmap;
        try {
            bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (error) {
            return file;
        }

        try {
            if (file.size <= TARGET_BYTES && Math.max(bitmap.width, bitmap.height) <= MAX_EDGE) { return file; }

            var best = null;
            var attempts = planAttempts(bitmap.width, bitmap.height);
            for (var i = 0; i < attempts.length; i++) {
                var attempt = attempts[i];
                var canvas = document.createElement('canvas');
                canvas.width = attempt.width;
                canvas.height = attempt.height;
                canvas.getContext('2d').drawImage(bitmap, 0, 0, attempt.width, attempt.height);
                var blob = await toWebp(canvas, attempt.quality);
                if (!blob || blob.type !== 'image/webp') { continue; }
                if (!best || blob.size < best.size) { best = blob; }
                if (blob.size <= TARGET_BYTES) { break; }
            }

            if (!best || best.size >= file.size) { return file; }

            return new File([best], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp', lastModified: Date.now() });
        } catch (error) {
            return file;
        } finally {
            if (bitmap.close) { bitmap.close(); }
        }
    }

    document.addEventListener('change', async function (event) {
        var input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-compress')) { return; }
        if (!input.files || input.files.length === 0) { return; }

        var form = input.form;
        var maxBytes = parseInt(input.getAttribute('data-max-bytes'), 10) || Infinity;
        var originals = Array.prototype.slice.call(input.files);
        var progress = toast('Preparing ' + (originals.length === 1 ? originals[0].name : originals.length + ' files') + '…', { type: 'loading' });
        form.classList.add('pointer-events-none', 'opacity-60');

        var prepared = [];
        var before = 0;
        var after = 0;

        try {
            for (var i = 0; i < originals.length; i++) {
                var file = originals[i];
                progress.update(
                    'Compressing ' + file.name + (originals.length > 1 ? ' (' + (i + 1) + '/' + originals.length + ')' : '') + '…',
                    { type: 'loading' }
                );
                var result = await compress(file);
                before += file.size;
                after += result.size;
                prepared.push(result);
            }
        } catch (error) {
            prepared = originals; // keep the original selection and let the server handle it
            before = after = originals.reduce(function (sum, f) { return sum + f.size; }, 0);
        }

        var tooBig = prepared.filter(function (f) { return f.size > maxBytes; });
        if (tooBig.length > 0) {
            progress.close();
            toast(
                tooBig[0].name + ' is ' + formatBytes(tooBig[0].size) + ', over the ' + formatBytes(maxBytes) + ' upload limit. '
                    + 'Choose a smaller file or raise the server limit.',
                { type: 'error' }
            );
            input.value = '';
            form.classList.remove('pointer-events-none', 'opacity-60');
            return;
        }

        var transfer = new DataTransfer();
        prepared.forEach(function (f) { transfer.items.add(f); });
        input.files = transfer.files;

        var saved = before > after ? ' (' + formatBytes(before) + ' → ' + formatBytes(after) + ')' : '';
        progress.update('Uploading ' + (prepared.length === 1 ? prepared[0].name : prepared.length + ' files') + saved + '…', { type: 'loading' });
        form.submit();
    });
})();
