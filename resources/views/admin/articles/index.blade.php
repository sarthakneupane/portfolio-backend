<x-admin.layout :title="$type->label()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $type->label() }}</h1>
            <p class="mt-1 text-sm text-slate-500">Drafts appear on the site with a “Draft” tag; hidden entries are not shown at all.</p>
        </div>
        <a href="{{ route("admin.{$type->segment()}.create") }}" class="btn-primary">New {{ $type === \App\Enums\ArticleType::Travel ? 'story' : 'note' }}</a>
    </div>

    <x-island name="sortable-list" :props="['resource' => 'articles', 'items' => $items]" />
</x-admin.layout>
