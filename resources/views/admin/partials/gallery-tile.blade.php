<div data-tile data-id="{{ $item['id'] }}" draggable="true" class="relative aspect-square cursor-grab overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
    <img src="{{ $item['thumb'] ?? $item['url'] }}" alt="{{ $item['alt'] ?? '' }}" draggable="false" class="h-full w-full object-cover">
    <button type="button" data-role="remove" aria-label="Remove {{ $item['original_name'] ?? 'image' }}" class="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black">
        <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
    </button>
</div>
