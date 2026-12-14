@props(['name', 'items' => [], 'max' => 40])
{{-- Several images in a chosen order. Writes a JSON id list into the hidden input. --}}
<div class="space-y-3" data-gallery data-max="{{ $max }}" data-picker-url="{{ route('admin.media.picker', ['type' => 'image']) }}">
    <input type="hidden" name="{{ $name }}" value="{{ json_encode(array_column($items, 'id')) }}" data-role="input">

    <div data-role="grid" class="grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(112px, 1fr))">
        @foreach ($items as $item)
            @include('admin.partials.gallery-tile', ['item' => $item])
        @endforeach
    </div>
    <p data-role="empty" @if (count($items)) hidden @endif class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">No gallery images yet</p>

    <div class="flex items-center gap-3">
        <button type="button" data-role="add" class="btn-secondary">
            <span class="material-symbols-outlined text-base" aria-hidden="true">add_photo_alternate</span>
            Add images
        </button>
        <span data-role="count" class="text-xs text-slate-500">{{ count($items) }} / {{ $max }}</span>
    </div>

    <dialog data-role="dialog" class="m-auto h-[80vh] w-[min(960px,94vw)] overflow-hidden rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-black/45">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
            <strong class="text-sm">Choose gallery images <span class="font-normal text-slate-500">— click images to add them</span></strong>
            <button type="button" data-role="close" class="btn-primary">Done</button>
        </div>
        <iframe data-role="frame" title="Media library" class="h-[calc(80vh-57px)] w-full border-0"></iframe>
    </dialog>
</div>
