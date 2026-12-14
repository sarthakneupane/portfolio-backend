@props(['name' => null, 'value' => [], 'placeholder' => 'Type and press Enter'])
{{-- List of strings. With a $name it posts name[]; without one the surrounding editor reads the [data-tag] chips. --}}
<div class="input flex !h-auto min-h-10 flex-wrap items-center gap-2 !py-1.5" data-tags @if ($name) data-name="{{ $name }}" @endif>
    @foreach (array_values(array_filter((array) $value, fn ($tag) => trim((string) $tag) !== '')) as $tag)
        <span data-tag="{{ $tag }}" class="inline-flex items-center gap-1 rounded-md bg-ad-hover px-2 py-0.5 text-sm">
            {{ $tag }}
            <button type="button" data-tag-remove aria-label="Remove {{ $tag }}" class="text-ad-muted hover:text-ad-text">
                <span class="material-symbols-outlined text-sm" aria-hidden="true">close</span>
            </button>
        </span>
    @endforeach
    <input type="text" data-tag-entry placeholder="{{ $placeholder }}" class="min-w-32 flex-1 border-0 bg-transparent p-0 text-sm outline-none focus:ring-0">
</div>
