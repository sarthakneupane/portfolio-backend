@php
    $name = $field['name'];
    $type = $field['type'];
    $current = old($name, $value);
    $error = $errors->first($name) ?: $errors->first($name.'.*');
@endphp
<div class="space-y-1.5">
    @if ($type === 'checkbox')
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" name="{{ $name }}" value="1" class="h-4 w-4 rounded border-slate-300" @checked($current)>
            {{ $field['label'] }}
        </label>
    @else
        <label for="field-{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $field['label'] }}</label>
        @switch($type)
            @case('textarea')
                <textarea id="field-{{ $name }}" name="{{ $name }}" rows="4" class="input">{{ $current }}</textarea>
                @break
            @case('select')
                <select id="field-{{ $name }}" name="{{ $name }}" class="input">
                    @foreach ($field['options'] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                @break
            @case('media')
                <x-island name="media-picker" :props="[
                    'name' => $name,
                    'value' => $current ? (int) $current : null,
                    'preview' => $previews[$name] ?? null,
                    'accept' => $field['accept'] ?? 'image',
                ]" />
                @break
            @case('gallery')
                <x-island name="media-gallery-picker" :props="[
                    'name' => $name,
                    'items' => $previews[$name] ?? [],
                    'max' => \App\Support\GalleryField::MAX,
                ]" />
                @break
            @case('tags')
                <x-island name="tags-input" :props="['name' => $name, 'value' => array_values(array_filter((array) ($current ?? [])))]" />
                @break
            @default
                <input id="field-{{ $name }}" type="{{ $type === 'url' ? 'url' : 'text' }}" name="{{ $name }}" value="{{ $current }}" class="input">
        @endswitch
    @endif

    @if ($error)
        <p class="text-xs text-red-600">{{ $error }}</p>
    @elseif (! empty($field['hint']))
        <p class="text-xs text-slate-500">{{ $field['hint'] }}</p>
    @endif
</div>
