@props(['resource', 'items', 'emptyText' => 'Nothing here yet.', 'statuses' => []])
@if (count($items) === 0)
    <div class="rounded-md border border-ad-line bg-ad-card px-5 py-12 text-center text-sm text-ad-muted">{{ $emptyText }}</div>
@else
    <div class="mb-4 flex flex-wrap items-center gap-3" data-list-filter>
        <div class="relative">
            <span class="material-symbols-outlined pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-base text-ad-muted" aria-hidden="true">search</span>
            <input type="search" data-filter-search placeholder="Search…" aria-label="Search this list" class="input !w-64 max-w-full !pl-9">
        </div>
        @if ($statuses)
            <select data-filter-status aria-label="Filter by status" class="input !w-auto">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <span data-filter-count class="text-xs text-ad-muted" role="status"></span>
    </div>
    <div class="overflow-hidden rounded-md border border-ad-line bg-ad-card" data-sortable data-resource="{{ $resource }}" data-reorder-url="{{ url('/admin/api/reorder') }}">
        @foreach ($items as $item)
            <div data-id="{{ $item['id'] }}" data-search="{{ \Illuminate\Support\Str::lower($item['label'].' '.($item['sublabel'] ?? '')) }}" data-status="{{ $item['status'] ?? '' }}" class="flex items-center gap-3 border-b border-ad-line px-4 py-3 last:border-0">
                <button type="button" data-handle aria-label="Drag to reorder" class="cursor-grab touch-none text-ad-muted hover:text-ad-text">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">drag_indicator</span>
                </button>
                <div class="min-w-0 flex-1">
                    @if (! empty($item['editModal']))
                        <button type="button" data-open-modal="{{ $item['editModal'] }}" class="text-left font-medium text-ad-text hover:text-ad-primary">{{ $item['label'] }}</button>
                    @else
                        <a href="{{ $item['editUrl'] }}" class="font-medium text-ad-text hover:text-ad-primary">{{ $item['label'] }}</a>
                    @endif
                    @if (! empty($item['sublabel']))
                        <div class="truncate text-xs text-ad-muted">{{ $item['sublabel'] }}</div>
                    @endif
                </div>
                @php $editClass = 'inline-flex items-center rounded-[8px] border border-ad-line p-1.5 text-ad-muted transition-colors hover:bg-ad-hover hover:text-ad-text'; @endphp
                @if (! empty($item['editModal']))
                    <button type="button" data-open-modal="{{ $item['editModal'] }}" aria-label="Edit {{ $item['label'] }}" title="Edit" class="{{ $editClass }}">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">edit</span>
                    </button>
                @else
                    <a href="{{ $item['editUrl'] }}" aria-label="Edit {{ $item['label'] }}" title="Edit" class="{{ $editClass }}">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">edit</span>
                    </a>
                @endif
                <form method="POST" action="{{ $item['deleteUrl'] }}" data-confirm="Delete “{{ $item['label'] }}”? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" aria-label="Delete {{ $item['label'] }}" title="Delete" class="inline-flex items-center rounded-[8px] border border-ad-line p-1.5 text-ad-error transition-colors hover:bg-ad-error-bg/40">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span>
                    </button>
                </form>
            </div>
        @endforeach
    </div>
    <p id="sortable-status" class="mt-2 h-4 text-xs text-ad-muted" role="status"></p>
    <p data-filter-empty hidden class="rounded-md border border-ad-line bg-ad-card px-5 py-10 text-center text-sm text-ad-muted">Nothing matches your filter.</p>

    <script>
        (function () {
            var bar = document.querySelector('[data-list-filter]');
            var list = document.querySelector('[data-sortable]');
            var search = bar.querySelector('[data-filter-search]');
            var status = bar.querySelector('[data-filter-status]');
            var count = bar.querySelector('[data-filter-count]');
            var empty = document.querySelector('[data-filter-empty]');

            function apply() {
                var term = search.value.trim().toLowerCase();
                var wanted = status ? status.value : '';
                var shown = 0;
                var rows = Array.prototype.slice.call(list.children);
                rows.forEach(function (row) {
                    var match = (!term || row.dataset.search.indexOf(term) !== -1) && (!wanted || row.dataset.status === wanted);
                    row.hidden = !match;
                    if (match) { shown++; }
                });
                var filtering = term !== '' || wanted !== '';
                count.textContent = filtering ? shown + ' of ' + rows.length : '';
                list.hidden = shown === 0;
                empty.hidden = shown !== 0;
            }

            search.addEventListener('input', apply);
            if (status) { status.addEventListener('change', apply); }
        })();
    </script>

    <script>
        (function () {
            var list = document.querySelector('[data-sortable]');
            var statusEl = document.getElementById('sortable-status');
            var dragging = null;
            var snapshot = null;

            function rows() { return Array.prototype.slice.call(list.children); }
            var toast = null;
            function say(text, type) {
                statusEl.textContent = text;
                if (window.adminToast) {
                    if (toast) { toast.close(); }
                    toast = window.adminToast(text, { type: type || 'info' });
                }
            }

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
                say('Saving order…', 'loading');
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
                    say('Order saved', 'success');
                }).catch(function (err) {
                    previous.forEach(function (r) { list.appendChild(r); });
                    say('Could not save order: ' + err.message, 'error');
                });
            }
        })();
    </script>
@endif
