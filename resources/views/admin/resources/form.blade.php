@php
    $heading = ($record->exists ? 'Edit ' : 'New ').strtolower($definition::singular());
    $action = $record->exists
        ? route('admin.resources.update', [$definition::key(), $record->getKey()])
        : route('admin.resources.store', $definition::key());
    // Full-page layout like Notes and Travel stories: the main fields on the left, the cover image on the right.
    $fields = collect($definition::fields());
    $sideFields = $fields->where('type', 'media');
    $mainFields = $fields->reject(fn (array $field) => $field['type'] === 'media');
@endphp
<x-admin.layout :title="$heading">
    <a href="{{ route('admin.resources.index', $definition::key()) }}" class="text-sm text-slate-500 hover:text-slate-800">← {{ $definition::title() }}</a>
    <h1 class="mt-2 mb-6 text-2xl font-semibold tracking-tight">{{ $heading }}</h1>

    <form method="POST" action="{{ $action }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($record->exists)
            @method('PUT')
        @endif

        <div class="min-w-0 space-y-6">
            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @foreach ($mainFields as $field)
                    @include('admin.partials.field', ['field' => $field, 'value' => $values[$field['name']] ?? null, 'previews' => $previews])
                @endforeach
            </section>
        </div>

        <aside class="space-y-6">
            @foreach ($sideFields as $field)
                <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    @include('admin.partials.field', ['field' => $field, 'value' => $values[$field['name']] ?? null, 'previews' => $previews])
                </section>
            @endforeach

            <button type="submit" class="btn-primary w-full justify-center">Save</button>
            <a href="{{ route('admin.resources.index', $definition::key()) }}" class="btn-secondary w-full justify-center">Cancel</a>
        </aside>
    </form>
</x-admin.layout>
