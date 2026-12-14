@php
    $listQuery = array_filter(['search' => $search ?: null, 'page' => $items->currentPage() > 1 ? $items->currentPage() : null]);
    $inUse = session('in_use', []);
    $label = fn (string $type) => str_replace('_', ' ', $type);
@endphp
<x-admin.layout title="Media library">
    <h1 class="mb-1 text-2xl font-semibold tracking-tight">Media library</h1>
    <p class="mb-6 text-sm text-slate-500">Upload once, reuse everywhere. Files still in use cannot be deleted.</p>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4">
            <div class="flex flex-wrap gap-2">
                <form method="GET" action="{{ route('admin.media.index') }}" class="flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search by name or alt text" class="input !w-80 max-w-full">
                    <button type="submit" class="btn-secondary">Search</button>
                </form>
                <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="btn-secondary cursor-pointer">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">upload</span>
                        <span data-upload-label>Upload</span>
                        <input type="file" name="files[]" multiple class="sr-only" data-compress data-max-bytes="{{ \App\Support\UploadLimit::bytes() }}">
                    </label>
                </form>
            </div>

            @if ($items->isEmpty())
                <p class="py-12 text-center text-sm text-slate-500">No media yet</p>
            @else
                <div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(128px, 1fr))">
                    @foreach ($items as $item)
                        <a href="{{ route('admin.media.index', [...$listQuery, 'selected' => $item->id]) }}"
                            @class([
                                'overflow-hidden rounded-lg border bg-white text-left transition hover:shadow',
                                'border-blue-500 ring-2 ring-blue-500' => $selected?->id === $item->id,
                                'border-slate-200' => $selected?->id !== $item->id,
                            ])>
                            @if ($item->isImage())
                                <img src="{{ $item->url('thumb') }}" alt="{{ $item->alt }}" loading="lazy" class="aspect-square w-full object-cover">
                            @else
                                <div class="flex aspect-square w-full items-center justify-center bg-slate-100 text-slate-400">
                                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">description</span>
                                </div>
                            @endif
                            <div class="truncate px-2 py-1 text-xs text-slate-600">{{ $item->original_name }}</div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($items->hasPages())
                <div>{{ $items->links() }}</div>
            @endif
        </div>
    </div>

    @if ($selected)
        <div class="fixed inset-0 z-50">
            <a href="{{ route('admin.media.index', $listQuery) }}" class="absolute inset-0 bg-black/45" aria-label="Close"></a>
            <aside class="absolute inset-y-0 right-0 flex w-full max-w-[440px] flex-col gap-6 overflow-y-auto border-l border-slate-200 bg-white p-6 shadow-xl" role="dialog" aria-label="{{ $selected->original_name }}">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="break-all text-base font-semibold">{{ $selected->original_name }}</h2>
                    <a href="{{ route('admin.media.index', $listQuery) }}" class="text-slate-500 hover:text-slate-900" aria-label="Close">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </a>
                </div>

                @if ($selected->isImage())
                    <img src="{{ $selected->url('thumb') }}" alt="{{ $selected->alt }}" class="w-full rounded-lg border border-slate-200">
                @endif

                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-slate-500">Type</dt>
                    <dd>{{ $selected->mime_type }}</dd>
                    <dt class="text-slate-500">Size</dt>
                    <dd>{{ \Illuminate\Support\Number::fileSize($selected->size_bytes, 1) }}</dd>
                    @if ($selected->width)
                        <dt class="text-slate-500">Dimensions</dt>
                        <dd>{{ $selected->width }} × {{ $selected->height }}px</dd>
                    @endif
                    <dt class="text-slate-500">URL</dt>
                    <dd><a href="{{ $selected->url() }}" target="_blank" rel="noreferrer" class="text-ad-primary underline">Open original</a></dd>
                </dl>

                <form method="POST" action="{{ route('admin.media.update', $selected) }}" class="flex flex-col gap-2">
                    @csrf
                    @method('PATCH')
                    <label for="media-alt" class="text-sm font-medium">Alt text</label>
                    <textarea id="media-alt" name="alt" rows="2" placeholder="Describe the image" class="input">{{ old('alt', $selected->alt) }}</textarea>
                    @error('alt')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn-primary">Save alt text</button>
                </form>

                <div class="flex flex-col gap-2">
                    <strong class="text-sm">Used in</strong>
                    @forelse ($usages as $usage)
                        <p class="border-b border-slate-200 py-1.5 text-sm">{{ $label($usage['type']) }}: {{ $usage['label'] }}</p>
                    @empty
                        <p class="text-sm text-slate-500">Not used anywhere</p>
                    @endforelse
                </div>

                @if ($inUse !== [])
                    <div class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
                        <p class="mb-1 font-medium">This file is still in use</p>
                        <ul class="list-disc pl-5">
                            @foreach ($inUse as $usage)
                                <li>{{ $label($usage['type']) }}: {{ $usage['label'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.media.destroy', $selected) }}" data-confirm="Delete “{{ $selected->original_name }}”? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-[8px] border border-red-500 px-4 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-500/10">Delete file</button>
                </form>
            </aside>
        </div>
    @endif

    <script src="{{ asset('js/media-upload.js') }}"></script>
</x-admin.layout>
