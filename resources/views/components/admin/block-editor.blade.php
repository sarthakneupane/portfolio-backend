@props(['name' => 'blocks', 'blocks' => [], 'previews' => [], 'errors' => []])
@php
    $types = ['heading' => 'Heading', 'paragraph' => 'Paragraph', 'image' => 'Image', 'quote' => 'Quote', 'route' => 'Route', 'tips' => 'Tips'];
    $blank = [
        'heading' => ['type' => 'heading', 'text' => ''],
        'paragraph' => ['type' => 'paragraph', 'text' => ''],
        'image' => ['type' => 'image', 'media_id' => null, 'caption' => ''],
        'quote' => ['type' => 'quote', 'text' => ''],
        'route' => ['type' => 'route', 'title' => '', 'stages' => [['label' => '', 'detail' => '']]],
        'tips' => ['type' => 'tips', 'title' => '', 'items' => []],
    ];
@endphp
{{-- Ordered article blocks. Inputs have no names: the script serializes them into the one hidden JSON field on submit. --}}
<div data-blocks class="space-y-4">
    <input type="hidden" name="{{ $name }}" value="{{ json_encode($blocks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}" data-role="serialized">

    <div data-role="list" class="space-y-4">
        @foreach ($blocks as $index => $block)
            @include('admin.partials.block', ['block' => $block, 'index' => $index, 'blockErrors' => $errors, 'previews' => $previews, 'types' => $types])
        @endforeach
    </div>
    <p data-role="empty" @if (count($blocks)) hidden @endif class="rounded-lg border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No content blocks yet</p>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm text-slate-500">Add block:</span>
        @foreach ($types as $type => $label)
            <button type="button" data-add-block="{{ $type }}" class="btn-secondary !px-3 !py-1.5 text-xs">
                <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>{{ $label }}
            </button>
        @endforeach
    </div>

    @foreach ($types as $type => $label)
        <template data-block-template="{{ $type }}">
            @include('admin.partials.block', ['block' => $blank[$type], 'index' => null, 'blockErrors' => [], 'previews' => [], 'types' => $types])
        </template>
    @endforeach
</div>
