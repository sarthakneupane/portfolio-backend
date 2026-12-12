<x-admin.layout title="Page content">
    <h1 class="mb-2 text-2xl font-semibold tracking-tight">Page content</h1>
    <p class="mb-6 max-w-3xl text-sm text-slate-500">
        Text shown across the public site. Leave a field empty to use the built-in default, shown as the placeholder.
        Separate paragraphs with a blank line.
    </p>

    <form method="POST" action="{{ route('admin.page-content.update') }}" class="max-w-3xl space-y-4">
        @csrf
        @method('PUT')

        @foreach ($sections as $section => $definition)
            <details class="rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->has("copy.{$section}.*")) open @endif>
                <summary class="cursor-pointer select-none px-6 py-4 text-sm font-semibold">{{ $definition['label'] }}</summary>
                <div class="space-y-5 border-t border-slate-100 p-6">
                    @foreach ($definition['fields'] as $field => $spec)
                        @php
                            $inputName = "copy[{$section}][{$field}]";
                            $errorKey = "copy.{$section}.{$field}";
                            $inputId = "field-{$section}-{$field}";
                            $current = old($errorKey, $values[$section][$field] ?? '');
                            $placeholder = \App\Support\PageCopy::defaultText($spec);
                        @endphp
                        <div class="space-y-1.5">
                            <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">{{ $spec['label'] }}</label>
                            @if ($spec['type'] === 'text')
                                <input id="{{ $inputId }}" type="text" name="{{ $inputName }}" value="{{ $current }}" placeholder="{{ $placeholder }}" maxlength="{{ $spec['max'] }}" class="input">
                            @else
                                <textarea id="{{ $inputId }}" name="{{ $inputName }}" rows="{{ $spec['type'] === 'paragraphs' ? 6 : 3 }}" placeholder="{{ $placeholder }}" class="input">{{ $current }}</textarea>
                            @endif
                            @error($errorKey)
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach

        <button type="submit" class="btn-primary">Save page content</button>
    </form>
</x-admin.layout>
