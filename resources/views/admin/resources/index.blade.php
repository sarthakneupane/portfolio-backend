<x-admin.layout :title="$definition::title()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $definition::title() }}</h1>
            <p class="mt-1 text-sm text-slate-500">Drag rows to change the order on the site. It saves automatically.</p>
        </div>
        <a href="{{ route('admin.resources.create', $definition::key()) }}" class="btn-primary">Add {{ strtolower($definition::singular()) }}</a>
    </div>

    <x-island name="sortable-list" :props="['resource' => $definition::table(), 'items' => $items]" />
</x-admin.layout>
