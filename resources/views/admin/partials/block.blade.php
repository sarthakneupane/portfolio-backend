@php
    $type = $block['type'] ?? 'paragraph';
    $error = fn (string $field) => $index === null ? null : ($blockErrors["blocks.{$index}.{$field}"][0] ?? null);
    $icon = 'inline-flex items-center rounded-[8px] border border-ad-line p-1 text-ad-muted transition-colors hover:bg-ad-hover hover:text-ad-text';
@endphp
<div data-block data-type="{{ $type }}" class="rounded-xl border border-slate-200 bg-ad-card">
    <div class="flex items-center gap-2 border-b border-slate-200 px-3 py-2">
        <span data-handle class="cursor-grab touch-none text-slate-400" title="Drag to reorder"><span class="material-symbols-outlined text-xl" aria-hidden="true">drag_indicator</span></span>
        <strong class="flex-1 text-sm">{{ $types[$type] ?? $type }}</strong>
        <button type="button" data-move="up" aria-label="Move up" title="Move up" class="{{ $icon }}"><span class="material-symbols-outlined text-base" aria-hidden="true">arrow_upward</span></button>
        <button type="button" data-move="down" aria-label="Move down" title="Move down" class="{{ $icon }}"><span class="material-symbols-outlined text-base" aria-hidden="true">arrow_downward</span></button>
        <button type="button" data-remove-block aria-label="Remove block" title="Remove" class="{{ $icon }} !text-ad-error"><span class="material-symbols-outlined text-base" aria-hidden="true">delete</span></button>
    </div>

    <div class="space-y-3 p-4">
        @if ($error('type'))
            <p class="text-xs text-red-600">{{ $error('type') }}</p>
        @endif

        @switch($type)
            @case('heading')
                <input type="text" data-field="text" value="{{ $block['text'] ?? '' }}" placeholder="Heading text" class="input">
                @if ($error('text')) <p class="text-xs text-red-600">{{ $error('text') }}</p> @endif
                <input type="text" data-field="id" value="{{ $block['id'] ?? '' }}" placeholder="Anchor id (optional, generated from the text)" class="input">
                @break

            @case('paragraph')
            @case('quote')
                <textarea data-field="text" rows="4" placeholder="{{ $type === 'quote' ? 'Quote' : 'Paragraph' }}" class="input">{{ $block['text'] ?? '' }}</textarea>
                @if ($error('text')) <p class="text-xs text-red-600">{{ $error('text') }}</p> @endif
                @break

            @case('image')
                @php $mediaId = $block['media_id'] ?? null; @endphp
                <x-admin.media-picker name="" :value="$mediaId ? (int) $mediaId : null" :preview="$mediaId ? ($previews[$mediaId] ?? null) : null" />
                @if ($error('media_id')) <p class="text-xs text-red-600">{{ $error('media_id') }}</p> @endif
                <input type="text" data-field="caption" value="{{ $block['caption'] ?? '' }}" placeholder="Caption (optional)" class="input">
                @break

            @case('route')
                <input type="text" data-field="title" value="{{ $block['title'] ?? '' }}" placeholder="Route title" class="input">
                @if ($error('title') || $error('stages')) <p class="text-xs text-red-600">{{ $error('title') ?: $error('stages') }}</p> @endif
                <div data-role="stages" class="space-y-2">
                    @foreach (($block['stages'] ?? [['label' => '', 'detail' => '']]) as $stage)
                        @include('admin.partials.route-stage', ['stage' => $stage])
                    @endforeach
                </div>
                <template data-stage-template>
                    @include('admin.partials.route-stage', ['stage' => ['label' => '', 'detail' => '']])
                </template>
                <button type="button" data-add-stage class="btn-secondary !px-3 !py-1.5 text-xs">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">add</span>Add stage
                </button>
                @break

            @case('tips')
                <input type="text" data-field="title" value="{{ $block['title'] ?? '' }}" placeholder="Tips title" class="input">
                @if ($error('title') || $error('items')) <p class="text-xs text-red-600">{{ $error('title') ?: $error('items') }}</p> @endif
                <x-admin.tags-input :value="$block['items'] ?? []" placeholder="Type a tip and press Enter" />
                @break
        @endswitch
    </div>
</div>
