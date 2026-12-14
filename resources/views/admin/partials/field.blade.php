@php
    $name = $field['name'];
    $type = $field['type'];
    // $useOld = false renders a form that was not the one just submitted (several forms can share a page).
    $useOld = $useOld ?? true;
    $fid = ($idPrefix ?? '').'field-'.$name;
    $current = $useOld ? old($name, $value) : $value;
    $error = $useOld ? ($errors->first($name) ?: $errors->first($name.'.*')) : null;
@endphp
<div class="space-y-1.5">
    @if ($type === 'checkbox')
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name="{{ $name }}" value="1" class="h-4 w-4 rounded border-slate-300" @checked($current)>
            {{ $field['label'] }}
        </label>
    @else
        <label for="{{ $fid }}" class="block text-sm font-medium text-slate-700">{{ $field['label'] }}</label>
        @switch($type)
            @case('textarea')
                <textarea id="{{ $fid }}" name="{{ $name }}" rows="4" class="input">{{ $current }}</textarea>
                @break
            @case('select')
                <select id="{{ $fid }}" name="{{ $name }}" class="input">
                    @foreach ($field['options'] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @break
            @case('media')
                <x-admin.media-picker
                    :name="$name"
                    :value="$current ? (int) $current : null"
                    :preview="$previews[$name] ?? null"
                    :accept="$field['accept'] ?? 'image'" />
                @break
            @case('gallery')
                <x-admin.gallery-picker :name="$name" :items="$previews[$name] ?? []" :max="\App\Support\GalleryField::MAX" />
                @break
            @case('tags')
                <x-admin.tags-input :name="$name" :value="(array) ($current ?? [])" />
                @break
            @default
                <input id="{{ $fid }}" type="{{ $type === 'url' ? 'url' : 'text' }}" name="{{ $name }}" value="{{ $current }}" class="input">
        @endswitch
    @endif

    @if ($error)
        <p class="text-xs text-red-600">{{ $error }}</p>
    @elseif (! empty($field['hint']))
        <p class="text-xs text-slate-500">{{ $field['hint'] }}</p>
    @endif
</div>
