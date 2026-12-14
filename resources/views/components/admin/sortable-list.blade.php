@props(['resource', 'items', 'emptyText' => 'Nothing here yet.'])
@if (count($items) === 0)
    <div class="rounded-md border border-ad-line bg-ad-card px-5 py-12 text-center text-sm text-ad-muted">{{ $emptyText }}</div>
@else
    <div class="overflow-hidden rounded-md border border-ad-line bg-ad-card" data-sortable data-resource="{{ $resource }}" data-reorder-url="{{ url('/admin/api/reorder') }}">
        @foreach ($items as $item)
            <div data-id="{{ $item['id'] }}" class="flex items-center gap-3 border-b border-ad-line px-4 py-3 last:border-0">
                <button type="button" data-handle aria-label="Drag to reorder" class="cursor-grab touch-none text-ad-muted hover:text-ad-text">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">drag_indicator</span>
                </button>
                <div class="min-w-0 flex-1">
                    <a href="{{ $item['editUrl'] }}" class="font-medium text-ad-text hover:text-ad-primary">{{ $item['label'] }}</a>
                    @if (! empty($item['sublabel']))
                        <div class="truncate text-xs text-ad-muted">{{ $item['sublabel'] }}</div>
                    @endif
                </div>
                <a href="{{ $item['editUrl'] }}" class="btn-secondary !px-3 !py-1 text-xs">Edit</a>
                <form method="POST" action="{{ $item['deleteUrl'] }}" onsubmit="return confirm('Delete “{{ e(addslashes($item['label'])) }}”? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" aria-label="Delete {{ $item['label'] }}" class="inline-flex items-center rounded-[8px] border border-ad-line p-1.5 text-ad-error transition-colors hover:bg-ad-error-bg/40">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span>
                    </button>
                </form>
            </div>
        @endforeach
    </div>
    <p id="sortable-status" class="mt-2 h-4 text-xs text-ad-muted" role="status"></p>

    <script>
        (function () {
            var list = document.querySelector('[data-sortable]');
            var statusEl = document.getElementById('sortable-status');
            var dragging = null;
            var snapshot = null;

            function rows() { return Array.prototype.slice.call(list.children); }
            function say(text) { statusEl.textContent = text; }

            rows().forEach(function (row) {
                var handle = row.querySelector('[data-handle]');
                handle.addEventListener('mousedown', function () { row.draggable = true; });
                handle.addEventListener('touchstart', function () { row.draggable = true; }, { passive: true });
                row.addEventListener('dragstart', function (e) {
                    dragging = row;
                    snapshot = rows();
                    row.classList.add('opacity-50');
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', row.dataset.id);
                });
                row.addEventListener('dragover', function (e) {
                    if (!dragging || dragging === row) return;
                    e.preventDefault();
                    var after = e.clientY > row.getBoundingClientRect().top + row.offsetHeight / 2;
                    list.insertBefore(dragging, after ? row.nextSibling : row);
                });
                row.addEventListener('dragend', function () {
                    row.draggable = false;
                    row.classList.remove('opacity-50');
                    var moved = rows().some(function (r, i) { return r !== snapshot[i]; });
                    dragging = null;
                    if (!moved) return;
                    save(snapshot);
                });
            });

            function save(previous) {
                say('Saving order…');
                fetch(list.dataset.reorderUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        resource: list.dataset.resource,
                        ids: rows().map(function (r) { return parseInt(r.dataset.id, 10); })
                    })
                }).then(function (res) {
                    if (!res.ok) throw new Error('Request failed (' + res.status + ')');
                    say('Order saved');
                }).catch(function (err) {
                    previous.forEach(function (r) { list.appendChild(r); });
                    say('Could not save order: ' + err.message);
                });
            }
        })();
    </script>
@endif
