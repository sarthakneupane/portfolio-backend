/* Single-image picker (components/admin/media-picker.blade.php). Delegated, so clones inside templates work. */
(function () {
    function role(root, name) { return root.querySelector('[data-role="' + name + '"]'); }

    function render(root, item) {
        var input = role(root, 'input');
        var has = !!item || !!input.value;
        role(root, 'selected').hidden = !has;
        role(root, 'choose').hidden = has;
        if (item) {
            var thumb = role(root, 'thumb');
            thumb.src = item.thumb || '';
            thumb.alt = item.alt || '';
            thumb.hidden = !item.thumb;
            role(root, 'file-icon').hidden = !!item.thumb;
            role(root, 'label').textContent = item.original_name;
        }
    }

    function open(root) {
        var frame = role(root, 'frame');
        if (!frame.getAttribute('src')) { frame.setAttribute('src', root.dataset.pickerUrl); }
        role(root, 'dialog').showModal();
    }

    document.addEventListener('click', function (event) {
        var control = event.target.closest('.media-picker [data-role]');
        if (!control) { return; }
        var root = control.closest('.media-picker');
        var name = control.dataset.role;

        if (name === 'choose' || name === 'open') { open(root); }
        else if (name === 'close' || (name === 'dialog' && event.target === control)) { role(root, 'dialog').close(); }
        else if (name === 'clear') { role(root, 'input').value = ''; render(root, null); }
    });

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin || !event.data || event.data.type !== 'media-picked') { return; }
        document.querySelectorAll('.media-picker').forEach(function (root) {
            var frame = role(root, 'frame');
            if (event.source !== frame.contentWindow) { return; }
            role(root, 'input').value = event.data.item.id;
            render(root, event.data.item);
            role(root, 'dialog').close();
        });
    });
})();
