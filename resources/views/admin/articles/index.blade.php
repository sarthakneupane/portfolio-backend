<x-admin.layout :title="$type->label()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $type->label() }}</h1>
            <p class="mt-1 text-sm text-slate-500">Only published entries appear on the site. Drafts and hidden entries are not shown.</p>
        </div>
        <a href="{{ route("admin.{$type->segment()}.create") }}" class="btn-primary">New {{ $type === \App\Enums\ArticleType::Travel ? 'story' : 'note' }}</a>
    </div>

    <x-admin.sortable-list :resource="'articles'" :items="$items" :statuses="['published' => 'Published', 'draft' => 'Draft', 'hidden' => 'Hidden']" />
</x-admin.layout>
