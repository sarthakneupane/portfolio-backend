/* Vanilla form widgets for the admin: tags input, gallery picker, block editor. No framework. */
(function () {
    'use strict';

    function toast(message, type) { if (window.adminToast) { window.adminToast(message, { type: type || 'info' }); } }
    function role(root, name) { return root.querySelector('[data-role="' + name + '"]'); }
    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text) { node.textContent = text; }
        return node;
    }
    function icon(name, size) {
        var span = el('span', 'material-symbols-outlined ' + (size || 'text-sm'), name);
        span.setAttribute('aria-hidden', 'true');
        return span;
    }

    /* ---------- drag-to-reorder for direct children of a container ---------- */
    function makeSortable(container, itemSelector, handleSelector, axis, onChange) {
        var dragging = null;

        if (handleSelector) {
            container.addEventListener('mousedown', function (event) {
                var handle = event.target.closest(handleSelector);
                var item = handle && handle.closest(itemSelector);
                if (item && item.parentNode === container) { item.draggable = true; }
            });
        }
        container.addEventListener('dragstart', function (event) {
            var item = event.target.closest(itemSelector);
            if (!item || item !== event.target || item.parentNode !== container) { return; }
            dragging = item;
            item.classList.add('opacity-50');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', 'reorder');
        });
        container.addEventListener('dragover', function (event) {
            if (!dragging) { return; }
            event.preventDefault();
            var over = event.target.closest(itemSelector);
            if (!over || over === dragging || over.parentNode !== container) { return; }
            var rect = over.getBoundingClientRect();
            var after = axis === 'y' ? event.clientY > rect.top + rect.height / 2 : event.clientX > rect.left + rect.width / 2;
            container.insertBefore(dragging, after ? over.nextSibling : over);
        });
        container.addEventListener('drop', function (event) { if (dragging) { event.preventDefault(); } });
        container.addEventListener('dragend', function () {
            if (!dragging) { return; }
            dragging.classList.remove('opacity-50');
            if (handleSelector) { dragging.draggable = false; }
            dragging = null;
            onChange();
        });
        document.addEventListener('mouseup', function () {
            if (handleSelector && !dragging) {
                container.querySelectorAll(itemSelector).forEach(function (item) { item.draggable = false; });
            }
        });
    }

    /* ---------- tags input ---------- */
    function tagValues(root) {
        return Array.prototype.map.call(root.querySelectorAll('[data-tag]'), function (tag) { return tag.dataset.tag; });
    }

    function tagsSync(root) {
        root.querySelectorAll('[data-tag-hidden]').forEach(function (input) { input.remove(); });
        if (!root.dataset.name) { return; }
        var values = tagValues(root);
        (values.length ? values : ['']).forEach(function (value) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = values.length ? root.dataset.name + '[]' : root.dataset.name;
            input.value = value;
            input.setAttribute('data-tag-hidden', '');
            root.appendChild(input);
        });
    }

    function tagsAdd(root, text) {
        text = text.trim();
        if (!text || tagValues(root).indexOf(text) !== -1) { return; }
        var chip = el('span', 'inline-flex items-center gap-1 rounded-md bg-ad-hover px-2 py-0.5 text-sm');
        chip.setAttribute('data-tag', text);
        chip.appendChild(document.createTextNode(text));
        var remove = el('button', 'text-ad-muted hover:text-ad-text');
        remove.type = 'button';
        remove.setAttribute('data-tag-remove', '');
        remove.setAttribute('aria-label', 'Remove ' + text);
        remove.appendChild(icon('close'));
        chip.appendChild(remove);
        root.insertBefore(chip, root.querySelector('[data-tag-entry]'));
        tagsSync(root);
    }

    function tagsCommit(root) {
        var entry = root.querySelector('[data-tag-entry]');
        entry.value.split(',').forEach(function (part) { tagsAdd(root, part); });
        entry.value = '';
    }

    document.addEventListener('keydown', function (event) {
        var entry = event.target.closest && event.target.closest('[data-tag-entry]');
        if (!entry) { return; }
        var root = entry.closest('[data-tags]');
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            tagsCommit(root);
        } else if (event.key === 'Backspace' && entry.value === '') {
            var last = root.querySelectorAll('[data-tag]');
            if (last.length) { last[last.length - 1].remove(); tagsSync(root); }
        }
    });
    document.addEventListener('focusout', function (event) {
        var entry = event.target.closest && event.target.closest('[data-tag-entry]');
        if (entry) { tagsCommit(entry.closest('[data-tags]')); }
    });
    document.addEventListener('click', function (event) {
        var remove = event.target.closest('[data-tag-remove]');
        if (remove) {
            var root = remove.closest('[data-tags]');
            remove.closest('[data-tag]').remove();
            tagsSync(root);
        }
    });

    /* ---------- gallery picker ---------- */
    function galleryTile(item) {
        var tile = el('div', 'relative aspect-square cursor-grab overflow-hidden rounded-lg border border-slate-200 bg-slate-100');
        tile.setAttribute('data-tile', '');
        tile.dataset.id = item.id;
        tile.draggable = true;
        var img = el('img', 'h-full w-full object-cover');
        img.src = item.thumb || item.url;
        img.alt = item.alt || '';
        img.draggable = false;
        var remove = el('button', 'absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black');
        remove.type = 'button';
        remove.setAttribute('data-role', 'remove');
        remove.setAttribute('aria-label', 'Remove ' + (item.original_name || 'image'));
        remove.appendChild(icon('close'));
        tile.appendChild(img);
        tile.appendChild(remove);
        return tile;
    }

    function gallerySync(root) {
        var ids = Array.prototype.map.call(root.querySelectorAll('[data-tile]'), function (tile) { return parseInt(tile.dataset.id, 10); });
        role(root, 'input').value = JSON.stringify(ids);
        role(root, 'count').textContent = ids.length + ' / ' + root.dataset.max;
        role(root, 'empty').hidden = ids.length > 0;
        return ids;
    }

    function initGallery(root) {
        makeSortable(role(root, 'grid'), '[data-tile]', null, 'x', function () { gallerySync(root); });
        gallerySync(root);
    }

    document.addEventListener('click', function (event) {
        var control = event.target.closest('[data-gallery] [data-role]');
        if (!control) { return; }
        var root = control.closest('[data-gallery]');
        var name = control.dataset.role;

        if (name === 'add') {
            var frame = role(root, 'frame');
            if (!frame.getAttribute('src')) { frame.setAttribute('src', root.dataset.pickerUrl); }
            role(root, 'dialog').showModal();
        } else if (name === 'close' || (name === 'dialog' && event.target === control)) {
            role(root, 'dialog').close();
        } else if (name === 'remove') {
            control.closest('[data-tile]').remove();
            gallerySync(root);
        }
    });

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin || !event.data || event.data.type !== 'media-picked') { return; }
        document.querySelectorAll('[data-gallery]').forEach(function (root) {
            if (event.source !== role(root, 'frame').contentWindow) { return; }
            var item = event.data.item;
            var ids = gallerySync(root);
            if (!item.is_image) { toast('Only images can be added to a gallery.', 'error'); }
            else if (ids.indexOf(item.id) !== -1) { toast('That image is already in the gallery.', 'info'); }
            else if (ids.length >= parseInt(root.dataset.max, 10)) { toast('A gallery can hold at most ' + root.dataset.max + ' images.', 'error'); }
            else { role(root, 'grid').appendChild(galleryTile(item)); gallerySync(root); toast('Image added.', 'success'); }
        });
    });

    /* ---------- block editor ---------- */
    function blockField(block, name) { return block.querySelector('[data-field="' + name + '"]'); }
    function fieldValue(block, name) { var input = blockField(block, name); return input ? input.value : ''; }

    function serializeBlock(block) {
        var type = block.dataset.type;
        var data = { type: type };

        if (type === 'heading') {
            data.text = fieldValue(block, 'text');
            var anchor = fieldValue(block, 'id').trim();
            if (anchor) { data.id = anchor; }
        } else if (type === 'paragraph' || type === 'quote') {
            data.text = fieldValue(block, 'text');
        } else if (type === 'image') {
            var mediaId = block.querySelector('.media-picker [data-role="input"]').value;
            data.media_id = mediaId ? parseInt(mediaId, 10) : null;
            data.caption = fieldValue(block, 'caption');
        } else if (type === 'route') {
            data.title = fieldValue(block, 'title');
            data.stages = Array.prototype.map.call(block.querySelectorAll('[data-stage]'), function (stage) {
                return { label: stage.querySelector('[data-field="stage-label"]').value, detail: stage.querySelector('[data-field="stage-detail"]').value };
            });
        } else if (type === 'tips') {
            data.title = fieldValue(block, 'title');
            var tags = block.querySelector('[data-tags]');
            tagsCommit(tags);
            data.items = tagValues(tags);
        }

        return data;
    }

    function initBlocks(root) {
        var list = role(root, 'list');
        var serialized = role(root, 'serialized');

        function refresh() { role(root, 'empty').hidden = list.children.length > 0; }
        function serialize() {
            serialized.value = JSON.stringify(Array.prototype.map.call(list.querySelectorAll(':scope > [data-block]'), serializeBlock));
        }

        makeSortable(list, '[data-block]', '[data-handle]', 'y', refresh);

        root.addEventListener('click', function (event) {
            var add = event.target.closest('[data-add-block]');
            if (add && add.closest('[data-blocks]') === root) {
                var template = root.querySelector('[data-block-template="' + add.dataset.addBlock + '"]');
                var block = document.importNode(template.content, true).firstElementChild;
                list.appendChild(block);
                refresh();
                var first = block.querySelector('input[data-field], textarea[data-field]');
                if (first) { first.focus(); }
                return;
            }

            var block = event.target.closest('[data-block]');
            if (!block || block.parentNode !== list) { return; }

            if (event.target.closest('[data-remove-block]')) {
                block.remove();
                refresh();
            } else if (event.target.closest('[data-move]')) {
                var up = event.target.closest('[data-move]').dataset.move === 'up';
                var sibling = up ? block.previousElementSibling : block.nextElementSibling;
                if (sibling) { list.insertBefore(block, up ? sibling : sibling.nextSibling); }
            } else if (event.target.closest('[data-add-stage]')) {
                var stage = document.importNode(block.querySelector('[data-stage-template]').content, true);
                role(block, 'stages').appendChild(stage);
            } else if (event.target.closest('[data-remove-stage]')) {
                var stages = role(block, 'stages');
                if (stages.children.length > 1) { event.target.closest('[data-stage]').remove(); }
            }
        });

        var form = root.closest('form');
        if (form) { form.addEventListener('submit', serialize); }
    }


    /* ---------- confirmation dialog: forms with data-confirm="message" ---------- */
    var pendingForm = null;

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var dialog = document.getElementById('confirm-dialog');
        if (!form.dataset || !form.dataset.confirm || !dialog) { return; }
        event.preventDefault();
        pendingForm = form;
        document.getElementById('confirm-message').textContent = form.dataset.confirm;
        dialog.showModal();
        dialog.querySelector('[data-confirm-cancel]').focus();
    });

    document.addEventListener('click', function (event) {
        var dialog = document.getElementById('confirm-dialog');
        if (!dialog || !dialog.open) { return; }
        if (event.target.closest('[data-confirm-accept]')) {
            var form = pendingForm;
            pendingForm = null;
            dialog.close();
            if (form) { HTMLFormElement.prototype.submit.call(form); }
        } else if (event.target.closest('[data-confirm-cancel]') || event.target === dialog) {
            pendingForm = null;
            dialog.close();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-tags]').forEach(tagsSync);
        document.querySelectorAll('[data-gallery]').forEach(initGallery);
        document.querySelectorAll('[data-blocks]').forEach(initBlocks);
    });
})();
