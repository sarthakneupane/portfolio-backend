<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Choose from library</title>
    <x-admin.head-assets />
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-ad-card p-5 font-sans text-ad-text antialiased">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap gap-2">
            <form method="GET" action="{{ route('admin.media.picker') }}" class="flex gap-2">
                @if ($type)
                    <input type="hidden" name="type" value="{{ $type }}">
                @endif
                <input type="search" name="search" value="{{ $search }}" placeholder="Search by name or alt text" class="input !w-72 max-w-full">
                <button type="submit" class="btn-secondary">Search</button>
            </form>
            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
                @csrf
                <label class="btn-secondary cursor-pointer">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">upload</span>
                    <span data-upload-label>Upload</span>
                    <input type="file" name="files[]" multiple @if ($type === 'image') accept="image/*" @endif class="sr-only" data-compress data-max-bytes="{{ \App\Support\UploadLimit::bytes() }}">
                </label>
            </form>
        </div>

        @if ($items->isEmpty())
            <p class="py-12 text-center text-sm text-ad-muted">No media yet</p>
        @else
            <div class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(128px, 1fr))">
                @foreach ($items as $item)
                    <button type="button" class="picker-item overflow-hidden rounded-lg border border-ad-line bg-ad-card text-left transition hover:shadow"
                        data-item="{{ json_encode((new \App\Http\Resources\Admin\MediaResource($item))->resolve(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}">
                        @if ($item->isImage())
                            <img src="{{ $item->url('thumb') }}" alt="{{ $item->alt }}" loading="lazy" class="aspect-square w-full object-cover">
                        @else
                            <div class="flex aspect-square w-full items-center justify-center bg-ad-hover text-ad-muted">
                                <span class="material-symbols-outlined text-2xl" aria-hidden="true">description</span>
                            </div>
                        @endif
                        <div class="truncate px-2 py-1 text-xs text-ad-muted">{{ $item->original_name }}</div>
                    </button>
                @endforeach
            </div>
        @endif

        @if ($items->hasPages())
            <div>{{ $items->links() }}</div>
        @endif
    </div>

    <x-admin.toasts />
    <script src="{{ asset('js/media-upload.js') }}"></script>
    <script>
        document.querySelectorAll('.picker-item').forEach(function (button) {
            button.addEventListener('click', function () {
                window.parent.postMessage({ type: 'media-picked', item: JSON.parse(button.dataset.item) }, window.location.origin);
            });
        });
    </script>
</body>
</html>
