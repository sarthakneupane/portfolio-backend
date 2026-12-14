@props(['name', 'value' => null, 'preview' => null, 'accept' => 'image'])
@php $uid = 'mp-'.\Illuminate\Support\Str::random(8); @endphp
<div id="{{ $uid }}" class="media-picker" data-picker-url="{{ route('admin.media.picker', $accept === 'image' ? ['type' => 'image'] : []) }}">
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-role="input">

    <div class="flex flex-wrap items-center gap-3">
        <div data-role="selected" @if (! $value) hidden @endif class="flex flex-wrap items-center gap-3">
            <img data-role="thumb" src="{{ $preview['thumb'] ?? '' }}" alt="{{ $preview['alt'] ?? '' }}" @if (empty($preview['thumb'])) hidden @endif class="h-20 w-20 rounded-lg border border-slate-200 object-cover">
            <div data-role="file-icon" @if (! empty($preview['thumb'])) hidden @endif class="flex h-20 w-20 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">description</span>
            </div>
            <span data-role="label" class="max-w-48 truncate text-sm text-slate-600">{{ $preview['original_name'] ?? ($value ? "Media #{$value}" : '') }}</span>
            <button type="button" data-role="open" class="btn-secondary">Change</button>
            <button type="button" data-role="clear" class="inline-flex items-center gap-2 rounded-[8px] border border-red-500 px-4 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-500/10">
                <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span>
                Remove
            </button>
        </div>
        <button type="button" data-role="choose" @if ($value) hidden @endif class="btn-secondary">
            <span class="material-symbols-outlined text-base" aria-hidden="true">image</span>
            Choose from library
        </button>
    </div>

    <dialog data-role="dialog" class="m-auto h-[80vh] w-[min(960px,94vw)] overflow-hidden rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-black/45">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <strong class="text-sm">Media library</strong>
            <button type="button" data-role="close" class="text-slate-500 hover:text-slate-900" aria-label="Close">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <iframe data-role="frame" title="Media library" class="h-[calc(80vh-49px)] w-full border-0"></iframe>
    </dialog>
</div>
