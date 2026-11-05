@php
    $heading = ($record->exists ? 'Edit ' : 'New ').strtolower($definition::singular());
    $action = $record->exists
        ? route('admin.resources.update', [$definition::key(), $record->getKey()])
        : route('admin.resources.store', $definition::key());
@endphp
<x-admin.layout :title="$heading">
    <a href="{{ route('admin.resources.index', $definition::key()) }}" class="text-sm text-slate-500 hover:text-slate-800">← {{ $definition::title() }}</a>
    <h1 class="mt-2 mb-6 text-2xl font-semibold tracking-tight">{{ $heading }}</h1>

    <form method="POST" action="{{ $action }}" class="max-w-3xl space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($record->exists)
            @method('PUT')
        @endif

        @foreach ($definition::fields() as $field)
            @include('admin.partials.field', ['field' => $field, 'value' => $values[$field['name']] ?? null, 'previews' => $previews])
        @endforeach

        <div class="flex gap-3 border-t border-slate-100 pt-6">
            <button type="submit" class="btn-primary">Save</button>
            <a href="{{ route('admin.resources.index', $definition::key()) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-admin.layout>
